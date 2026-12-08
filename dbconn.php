<?php 
	date_default_timezone_set('Asia/Manila');
	$host = "localhost";
	$user = "barangay_app";
	$pass = 'P@$$w0rd';
	$db = "service_monitoring2";
	$charset = "utf8mb4";

	define('UNCLAIMED_ALERT_HOURS', 48);
	define('DEFAULT_DEADLINE_DAYS', 30);
	define('RETENTION_MONTHS', 3);

	$dsn = "mysql:host=$host;dbname=$db;charset=$charset;";
	$attributes = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	try {
		$pdo = new PDO($dsn, $user, $pass, $attributes);
		$pdo->exec("SET time_zone = '+08:00'");
	} catch (PDOException $e) {
		die("Connection Error " . $e->getmessage());
	}
?>