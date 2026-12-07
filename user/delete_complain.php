<?php
session_start();
require_once "../dbconn.php";
require_once "../update_photos.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

// deleting changes data, so only a POST with a valid token is accepted
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete_id'])) {
	header("location:index.php");
	exit();
}
csrf_check();

$id = (int) $_POST['delete_id'];

$select = "SELECT photo_path, reference_no, category, department, status FROM complaints WHERE ID = :id AND acc_id = :accId AND status = 'Pending'";
$prep = $pdo->prepare($select);
$prep->execute([
	":id"    => $id,
	":accId" => $_SESSION['ID']
]);
$complaint = $prep->fetch();

if ($complaint) {
	// deletes the complaint
	$delete = "DELETE FROM complaints WHERE ID = :id AND acc_id = :accId AND status = 'Pending'";
	$del = $pdo->prepare($delete);
	$del->execute([
		":id"    => $id,
		":accId" => $_SESSION['ID']
	]);

	// deletes the photo only if the complaint was really deleted
		if ($del->rowCount() === 1) {
		// keep a record that it was deleted (no personal details)
		$log = $pdo->prepare("INSERT INTO deletion_log (reference_no, category, department, status, deleted_by, reason)
			VALUES (:ref, :cat, :dept, :status, :me, 'resident')");
		$log->execute([
			":ref"    => $complaint['reference_no'],
			":cat"    => $complaint['category'],
			":dept"   => $complaint['department'],
			":status" => $complaint['status'],
			":me"     => $_SESSION['ID']
		]);

		delete_update_photos($pdo, $id);

		if ($complaint['photo_path'] != '') {
			$file = __DIR__ . '/uploads/' . basename($complaint['photo_path']);
			if (is_file($file)) {
				unlink($file);
			}
		}
	}
}

header("location:index.php");
exit();
