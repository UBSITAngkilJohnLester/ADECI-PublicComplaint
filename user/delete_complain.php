<?php
session_start();
require_once "../dbconn.php";
require_once "../update_photos.php";
require_once "../csrf.php";

<<<<<<< HEAD
	$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
	$prep->execute([$_SESSION['ID']]);
	$account = $prep->fetch();
=======
if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

<<<<<<< HEAD
	$select = "SELECT photo_path FROM complaints WHERE id = :id AND acc_id = :accId AND status = 'Pending'";
	$prep = $pdo->prepare($select);
	$prep->execute([
		":id"    => $_GET['id'],
		":accId" => $_SESSION['ID']
	]);
	$rows = $prep->fetchAll();

	if (count($rows) > 0) {
		// deletes the photo if there is one
		$photo = $rows[0]['photo_path'];
		if ($photo != '' && file_exists($photo)) {
			unlink($photo);
		}

		$delete = "DELETE FROM complaints WHERE id = :id AND acc_id = :accId AND status = 'Pending'";
		$prep = $pdo->prepare($delete);
		$prep->execute([
			":id"    => $_GET['id'],
			":accId" => $_SESSION['ID']
		]);
	}
=======
if (!$account || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

// deleting changes data, so only a POST with a valid token is accepted
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete_id'])) {
	header("location:index.php");
	exit();
}
csrf_check();

$id = (int) $_POST['delete_id'];

// finds the complaint and makes sure it's the resident's own and still pending
$select = "SELECT photo_path FROM complaints WHERE ID = :id AND acc_id = :accId AND status = 'Pending'";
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
