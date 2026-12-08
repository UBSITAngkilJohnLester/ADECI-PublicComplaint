<?php
// [NOTIFICATIONS] new file: the admin types the sender Gmail and its App Password here,
// so nobody has to edit dbconn.php. Saved in the mail_settings table.
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status, email FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

$settings = ['enabled' => 1, 'gmail' => '', 'app_password' => '', 'from_name' => 'Barangay Camp 7'];
$tableMissing = false;
try {
	$settings = $pdo->query("SELECT enabled, gmail, app_password, from_name FROM mail_settings WHERE ID = 1")->fetch() ?: $settings;
} catch (PDOException $ex) {
	$tableMissing = true;   // the mail_settings table isn't there yet (see the message on the page)
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$tableMissing) {
	csrf_check();

	$gmail = trim($_POST['gmail'] ?? '');
	// Google shows the App Password as "abcd efgh ijkl mnop": the spaces are removed here
	$password = preg_replace('/\s+/', '', $_POST['app_password'] ?? '');
	$fromName = mb_substr(trim($_POST['from_name'] ?? ''), 0, 100);
	$enabled = isset($_POST['enabled']) ? 1 : 0;

	if ($password === '') {
		$password = $settings['app_password'];      // left empty = keep the saved one
	}
	if ($fromName === '') {
		$fromName = 'Barangay Camp 7';
	}

	if ($gmail !== '' && !filter_var($gmail, FILTER_VALIDATE_EMAIL)) {
		$message = "Please enter a valid Gmail address.";
		$messageType = 'danger';
	} elseif ($password !== '' && !preg_match('/^[A-Za-z]{16}$/', $password)) {
		$message = "The App Password should be the 16 letters Google showed you (spaces are fine).";
		$messageType = 'danger';
	} else {
		$save = $pdo->prepare("INSERT INTO mail_settings (ID, enabled, gmail, app_password, from_name) VALUES (1, ?, ?, ?, ?)
			ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), gmail = VALUES(gmail), app_password = VALUES(app_password), from_name = VALUES(from_name)");
		$save->execute([$enabled, $gmail, $password, $fromName]);
		$settings = ['enabled' => $enabled, 'gmail' => $gmail, 'app_password' => $password, 'from_name' => $fromName];

		// emails that failed in the last day (e.g. because of a wrong password) get another try
		$pdo->exec("UPDATE email_queue SET status = 'pending', attempts = 0, claimed_at = NULL WHERE status = 'failed' AND created_at > NOW() - INTERVAL 1 DAY");

		$message = "Saved.";

		if (isset($_POST['test'])) {
			if ($gmail === '' || $password === '') {
				$message = "Saved, but fill in both the Gmail address and the App Password before testing.";
				$messageType = 'warning';
			} else {
				// the constants were loaded before saving, so the test uses the values just typed in
				// test goes to the address typed in "Send Test To", else the admin's own saved email, else the sender itself
				$to = trim($_POST['test_to'] ?? '');
				if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
					$to = filter_var($account['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $account['email'] : $gmail;
				}
				$result = notif_test_send($gmail, $password, $fromName, $to);
				if ($result === true) {
					$message = "Saved. A test email was sent to " . $to . ". Check the inbox (and Spam).";
				} else {
					$message = "Saved, but the test email failed: " . $result;
					$messageType = 'danger';
				}
			}
		}
	}
}

// Sends one test email with the given login (not the saved constants).
function notif_test_send(string $gmail, string $password, string $fromName, string $to)
{
	if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
		if (is_file(__DIR__ . '/../PHPMailer/src/PHPMailer.php')) {
			require_once __DIR__ . '/../PHPMailer/src/Exception.php';
			require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
			require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
		} elseif (is_file(__DIR__ . '/../vendor/autoload.php')) {
			require_once __DIR__ . '/../vendor/autoload.php';
		} else {
			return "PHPMailer is not installed (copy it to the PHPMailer folder).";
		}
	}
	$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
	try {
		$mail->isSMTP();
		$mail->Host = MAIL_HOST;
		$mail->Port = MAIL_PORT;
		$mail->SMTPAuth = true;
		$mail->Username = $gmail;
		$mail->Password = $password;
		$mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
		$mail->Timeout = 15;
		$mail->CharSet = 'UTF-8';
		$mail->setFrom($gmail, $fromName);
		$mail->addAddress($to);
		$mail->Subject = '[' . $fromName . '] Test email';
		$mail->Body = 'This is a test email from ' . APP_NAME . '. Email notifications are working.';
		$mail->send();
		return true;
	} catch (\PHPMailer\PHPMailer\Exception $ex) {
		return $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $ex->getMessage();
	}
}

$e = function ($s) {
	return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
$hasPassword = $settings['app_password'] !== '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Email Settings</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/user.css">
	<link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="page-account">
	<?php
	$pageWidth = 'wide';
	$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM accounts WHERE status = 'user' AND verification_status = 'pending'")->fetchColumn();
	require_once "admin_sidebar.php";
	?>

	<div class="account-wrap">
		<div class="account-header">
			<h1>Email Settings</h1>
		</div>

		<p>The Gmail account that sends every notification email. Set it once here; everyone's own address is saved on their Email Notifications page.</p>

		<?php if ($tableMissing) { ?>
			<div class="alert alert-warning">The <strong>mail_settings</strong> table is missing and the system's MySQL user isn't allowed to create it. Open phpMyAdmin, select <strong>service_monitoring</strong>, go to the SQL tab and run the <strong>mail_settings</strong> part at the end of notifications_migration.sql. Then reload this page.</div>
		<?php } ?>
		<?php if ($message !== '') { ?>
			<div class="alert alert-<?php echo $e($messageType); ?>"><?php echo $e($message); ?></div>
		<?php } ?>

		<div class="account-card">
			<form method="post" autocomplete="off">
				<?php echo csrf_field(); ?>
				<table class="account-table notif-settings">
					<tr>
						<th><label for="gmail">Sender Gmail:</label></th>
						<td>
							<input type="email" class="form-control" id="gmail" name="gmail" value="<?php echo $e($settings['gmail']); ?>" placeholder="e.g. barangaycamp7.notify@gmail.com" maxlength="255">
						</td>
					</tr>
					<tr>
						<th><label for="app_password">App Password:</label></th>
						<td>
							<input type="password" class="form-control" id="app_password" name="app_password" value="" placeholder="<?php echo $hasPassword ? 'Saved. Leave empty to keep it' : 'abcd efgh ijkl mnop'; ?>" autocomplete="new-password">
							<div class="form-text">Create it at myaccount.google.com/apppasswords while signed in to the sender Gmail (2-Step Verification must be on). Spaces are fine.</div>
						</td>
					</tr>
					<tr>
						<th><label for="from_name">Sender Name:</label></th>
						<td>
							<input type="text" class="form-control" id="from_name" name="from_name" value="<?php echo $e($settings['from_name']); ?>" maxlength="100">
						</td>
					</tr>
					<tr>
						<th><label for="test_to">Send Test To:</label></th>
						<td>
							<input type="email" class="form-control" id="test_to" name="test_to" value="<?php echo $e($_POST['test_to'] ?? ($account['email'] ?? '')); ?>" maxlength="255">
							<div class="form-text">Only for the test button. Real notifications go to each person's own saved email.</div>
						</td>
					</tr>
					<tr>
						<th><label for="enabled">Send Emails:</label></th>
						<td>
							<div class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" <?php echo $settings['enabled'] ? 'checked' : ''; ?>>
								<label class="form-check-label" for="enabled">Email notifications are on</label>
							</div>
						</td>
					</tr>
				</table>

				<div class="account-actions">
					<div class="left-actions">
						<button type="submit" name="save" class="edit-btn">Save</button>
						<button type="submit" name="test" class="back-btn">Save and send a test email</button>
						<a href="index.php" class="back-btn">Back</a>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php require_once "admin_sidebar_end.php"; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>

</html>
