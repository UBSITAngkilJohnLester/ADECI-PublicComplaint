<?php
session_start();
require_once "dbconn.php";

if (isset($_POST['login'])) {
	$username = $_POST['username'];
	$password = $_POST['password'];

	$sql = "SELECT * FROM accounts WHERE username = ?";
	$prep = $pdo->prepare($sql);
	$prep->execute([$username]);
	$user = $prep->fetch();

	if (!$user || !password_verify($password, $user['password'])) {
		header("location:index.php");
		exit();
	}

	$redirects = [
		'admin'               => 'admin/index.php',
		'user'                => 'user/index.php',
		'barangay_captain'    => 'head_officer/index.php',
		'environment_officer' => 'environment_officer/index.php',
		'health_officer'      => 'health_officer/index.php',
		'secretary'           => 'secretary/index.php',
	];

	if (!isset($redirects[$user['status']])) {
		header("location:index.php");
		exit();
	}

	session_regenerate_id(true);
	$_SESSION['USERNAME']  = $user['username'];
	$_SESSION['FIRSTNAME'] = $user['firstname'];
	$_SESSION['ID']        = $user['ID'];

	if ($user['must_change_password']) {
		header("location:change_password.php");
		exit();
	}

	header("location:" . $redirects[$user['status']]);
	exit();
}