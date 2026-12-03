<?php
session_start();
require_once "dbconn.php";

function photo_not_found(): void
{
	http_response_code(404);
	exit("Not found.");
}

// must be logged in
if (!isset($_SESSION['ID'])) {
	photo_not_found();
}

$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account) {
	photo_not_found();
}

// which photo?
$updateId = (int) ($_GET['update'] ?? 0);

if ($updateId > 0) {
	$prep = $pdo->prepare("SELECT complaints.acc_id, complaint_update_photos.photo_path
		FROM complaint_update_photos
		JOIN complaints ON complaint_update_photos.complaint_id = complaints.ID
		WHERE complaint_update_photos.ID = ?");
	$prep->execute([$updateId]);
} else {
	$prep = $pdo->prepare("SELECT acc_id, photo_path FROM complaints WHERE ID = ?");
	$prep->execute([(int) ($_GET['id'] ?? 0)]);
}
$complaint = $prep->fetch();

if (!$complaint || $complaint['photo_path'] == '') {
	photo_not_found();
}

// who may see it
$staffRoles = ['barangay_captain', 'secretary', 'environment_officer', 'health_officer'];
$isOwner = $account['status'] === 'user' && (int) $complaint['acc_id'] === (int) $_SESSION['ID'];

if (!$isOwner && !in_array($account['status'], $staffRoles, true)) {
	photo_not_found();
}

// where the photos are stored.
$file = __DIR__ . '/user/uploads/' . basename($complaint['photo_path']);

$types = [
	'jpg'  => 'image/jpeg',
	'jpeg' => 'image/jpeg',
	'png'  => 'image/png',
	'webp' => 'image/webp',
];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

if (!is_file($file) || !isset($types[$ext])) {
	photo_not_found();
}

// let other requests on this session continue while the file is sent
session_write_close();

// the browser may keep a copy, but must ask first, so a replaced photo shows up right away
$etag = '"' . md5($file . filemtime($file) . filesize($file)) . '"';
header("ETag: " . $etag);
header("Cache-Control: private, no-cache");
header("X-Content-Type-Options: nosniff");

if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
	http_response_code(304);
	exit();
}

header("Content-Type: " . $types[$ext]);
header("Content-Length: " . filesize($file));
readfile($file);