<?php
// ============================================================
// [NOTIFICATIONS] The bell's background requests come here. Answers are in XML.
// (XMLHttpRequest in notifications_lib.php sends the request and reads the XML.)
//
//   GET  notifications.php?action=fetch&after=ID   -> XML for the bell
//   POST action=mark_read (id=ID or all=1) + csrf  -> marks as read, XML answer
//
// Example answer of "fetch":
//   <notifications unread="2" latest_id="41" version="9b1c...">
//     <items>
//       <notification id="41" type="complaint_new" read="0" age="12">
//         <title>New complaint CMP-...</title>
//         <message>A resident filed ...</message>
//         <link>head_officer/manage_complaints.php?department=...</link>
//       </notification>
//     </items>
//     <fresh> (the new ones since "after", same format) </fresh>
//   </notifications>
// ============================================================
session_start();
require_once __DIR__ . "/dbconn.php";
require_once __DIR__ . "/notifications_lib.php";
require_once __DIR__ . "/csrf.php";

header('Content-Type: text/xml; charset=utf-8');
header('Cache-Control: no-store');

// Sends one XML document and stops.
function notif_send_xml(DOMDocument $doc): void
{
	echo $doc->saveXML();
	exit();
}

// <error code="..."/> with an HTTP status code
function notif_xml_error(int $http, string $code): void
{
	http_response_code($http);
	$doc = new DOMDocument('1.0', 'UTF-8');
	$err = $doc->createElement('error');
	$err->setAttribute('code', $code);
	$doc->appendChild($err);
	notif_send_xml($doc);
}

// Adds <notification> elements (one per row) to $parent.
// createTextNode() escapes <, > and &, so titles and messages can't break the XML.
function notif_xml_list(DOMDocument $doc, DOMElement $parent, array $rows): void
{
	foreach ($rows as $r) {
		$n = $doc->createElement('notification');
		$n->setAttribute('id', (string) (int) $r['ID']);
		$n->setAttribute('type', (string) $r['type']);
		$n->setAttribute('read', (string) (int) $r['is_read']);
		$n->setAttribute('age', (string) max(0, (int) $r['age']));
		foreach (['title', 'message', 'link'] as $field) {
			$child = $doc->createElement($field);
			$child->appendChild($doc->createTextNode((string) ($r[$field] ?? '')));
			$n->appendChild($child);
		}
		$parent->appendChild($n);
	}
}

if (!isset($_SESSION['ID'])) {
	notif_xml_error(401, 'not_logged_in');
}
$accId = (int) $_SESSION['ID'];
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

function notif_unread(PDO $pdo, int $accId): int
{
	$prep = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE acc_id = ? AND is_read = 0");
	$prep->execute([$accId]);
	return (int) $prep->fetchColumn();
}

if ($action === 'fetch') {
	// read-only: release the session so other pages don't wait
	session_write_close();
	// "after" is left out on the first check of a page; after=0 means "I have none yet"
	$after = isset($_GET['after']) ? max(0, (int) $_GET['after']) : -1;

	// a short fingerprint of the complaints data; it changes on any new / changed / deleted complaint or feedback
	$version = notif_data_version($pdo);

	// turns complaint changes into notifications (new complaint, status change, assigned, reopened...)
	notif_watch($pdo, $version);

	// age in seconds is worked out by MySQL itself, so PHP's and MySQL's time zones can't disagree
	$cols = "ID, type, title, message, link, is_read, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age";
	$prep = $pdo->prepare("SELECT $cols FROM notifications WHERE acc_id = ? ORDER BY ID DESC LIMIT " . (int) NOTIF_LIST_LIMIT);
	$prep->execute([$accId]);
	$items = $prep->fetchAll();

	// new ones since the last check (shown as a pop-up)
	$fresh = [];
	if ($after >= 0) {
		$prep = $pdo->prepare("SELECT $cols FROM notifications WHERE acc_id = ? AND ID > ? AND is_read = 0 ORDER BY ID LIMIT 5");
		$prep->execute([$accId, $after]);
		$fresh = $prep->fetchAll();
	}

	$prep = $pdo->prepare("SELECT COALESCE(MAX(ID), 0) FROM notifications WHERE acc_id = ?");
	$prep->execute([$accId]);
	$latestId = (int) $prep->fetchColumn();

	// now and then, remove read notifications older than RETENTION_MONTHS (from dbconn.php)
	if (mt_rand(1, 50) === 1) {
		$months = defined('RETENTION_MONTHS') ? (int) RETENTION_MONTHS : 3;
		$pdo->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < (NOW() - INTERVAL $months MONTH)")->execute();
	}

	$doc = new DOMDocument('1.0', 'UTF-8');
	$top = $doc->createElement('notifications');
	$top->setAttribute('unread', (string) notif_unread($pdo, $accId));
	$top->setAttribute('latest_id', (string) $latestId);
	$top->setAttribute('version', $version);
	$doc->appendChild($top);

	$itemsEl = $doc->createElement('items');
	notif_xml_list($doc, $itemsEl, $items);
	$top->appendChild($itemsEl);

	$freshEl = $doc->createElement('fresh');
	notif_xml_list($doc, $freshEl, $fresh);
	$top->appendChild($freshEl);

	notif_send_xml($doc);
}

if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_check();
	session_write_close();
	if (!empty($_POST['all'])) {
		$prep = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE acc_id = ? AND is_read = 0");
		$prep->execute([$accId]);
	} else {
		// acc_id in the WHERE: nobody can mark someone else's notification
		$prep = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE ID = ? AND acc_id = ? AND is_read = 0");
		$prep->execute([(int) ($_POST['id'] ?? 0), $accId]);
	}
	$doc = new DOMDocument('1.0', 'UTF-8');
	$ok = $doc->createElement('result');
	$ok->setAttribute('ok', '1');
	$ok->setAttribute('unread', (string) notif_unread($pdo, $accId));
	$doc->appendChild($ok);
	notif_send_xml($doc);
}

notif_xml_error(400, 'unknown_action');
