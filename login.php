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
<<<<<<< HEAD
		exit();
=======
	} else {
		foreach ($rows as $row) {
			if (password_verify($password, $row['password']) && $row['status'] == "admin") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];

				header("location:admin/index.php");
				exit();
			} else if (password_verify($password, $row['password']) && $row['status'] == "user") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];

				header("location:user/index.php");
				exit();
			} else if (password_verify($password, $row['password']) && $row['status'] == "head_officer") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];

				header("location:head_officer/index.php");
				exit();
			} else if (password_verify($password, $row['password']) && $row['status'] == "environment_officer") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];

				header("location:environment_officer/index.php");
				exit();
			}else if (password_verify($password, $row['password']) && $row['status'] == "health_officer") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];


				header("location:health_officer/index.php");
				exit();

			} else if (password_verify($password, $row['password']) && $row['status'] == "secretary") {
				$_SESSION['USERNAME'] = $row['username'];
				$_SESSION['FIRSTNAME'] = $row['firstname'];
				$_SESSION['ID'] = $row['ID'];

				header("location:secretary/index.php");
				exit();
			}else{
				header("location:index.php");
				exit();
			}
		}
>>>>>>> 81295bbb9632ace263084bb86a4494b5ea87d1b4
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