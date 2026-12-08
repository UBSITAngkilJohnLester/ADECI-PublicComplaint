<?php
// ============================================================
// [NOTIFICATIONS] New file (replaces the old email version). The bell's AJAX calls come here.
//
//   GET  notifications.php?action=fetch&after=ID   -> JSON for the bell
//   POST action=mark_read (id=ID or all=1) + csrf  -> marks as read
// ============================================================
session_start();
require_once __DIR__ . "/dbconn.php";
require_once __DIR__ . "/notifications_lib.php";
require_once __DIR__ . "/csrf.php";

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['ID'])) {
	http_response_code(401);
	echo json_encode(['error' => 'not_logged_in']);
	exit();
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
	$after = max(0, (int) ($_GET['after'] ?? 0));

	// age in seconds is worked out by MySQL itself, so PHP's and MySQL's time zones can't disagree
	$cols = "ID, type, title, message, link, is_read, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age";
	$prep = $pdo->prepare("SELECT $cols FROM notifications WHERE acc_id = ? ORDER BY ID DESC LIMIT " . (int) NOTIF_LIST_LIMIT);
	$prep->execute([$accId]);
	$items = $prep->fetchAll();

	// new ones since the last check (shown as a pop-up)
	$fresh = [];
	if ($after > 0) {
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

	$clean = function (array $list) {
		foreach ($list as &$n) {
			$n['ID'] = (int) $n['ID'];
			$n['is_read'] = (int) $n['is_read'];
			$n['age'] = max(0, (int) $n['age']);
		}
		return $list;
	};
	// [NOTIFICATIONS] live dashboards: a short fingerprint of the complaints and feedback tables.
	// It changes whenever a complaint is filed, edited, resolved, reopened or deleted, or feedback is sent,
	// and the bell script then reloads the page content (counts and lists) without a manual refresh.
	$version = '';
	foreach ([
		"SELECT COUNT(*), COALESCE(MAX(ID), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', ID, status, department, category, priority, deadline, assigned_to, officer_remarks, date_responded, date_resolved, last_update))), 0) FROM complaints",
		"SELECT COUNT(*), COALESCE(MAX(ID), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', ID, complaint_id, resolution_status))), 0) FROM feedback",
		"SELECT COUNT(*), COALESCE(MAX(ID), 0) FROM complaint_update_photos",
	] as $sql) {
		try { $version .= implode(',', $pdo->query($sql)->fetch(PDO::FETCH_NUM)) . ';'; } catch (Exception $ex) { $version .= 'x;'; }
	}

	echo json_encode([
		'unread' => notif_unread($pdo, $accId),
		'latest_id' => $latestId,
		'items' => $clean($items),
		'fresh' => $clean($fresh),
		'version' => md5($version),   // [NOTIFICATIONS] live dashboards
	]);
	exit();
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
	echo json_encode(['ok' => true, 'unread' => notif_unread($pdo, $accId)]);
	exit();
}

http_response_code(400);
echo json_encode(['error' => 'unknown_action']);
