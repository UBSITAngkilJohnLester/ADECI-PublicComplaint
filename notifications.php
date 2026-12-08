<?php
// ============================================================
// [NOTIFICATIONS] new file. The bell's AJAX calls come here, and it is
// also the "Email notifications" settings page.
//
//   GET  notifications.php?action=fetch&after=ID  -> JSON for the bell
//   POST action=mark_read (id=ID or all=1) + csrf -> marks as read
//   POST action=send_emails                       -> sends queued emails
//   GET  notifications.php                        -> email settings page
//
// Optional, so emails also go out when nobody is logged in
// (Windows Task Scheduler, every minute):
//   C:\xampp\php\php.exe C:\xampp\htdocs\service_monitoring\notifications.php
// ============================================================
$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
	session_start();
}
require_once __DIR__ . "/dbconn.php";
require_once __DIR__ . "/csrf.php";

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// ---------- sending queued emails (CLI or background AJAX) ----------
function notif_send_queued(PDO $pdo, bool $cleanup): array
{
	$sent = 0;
	$failed = 0;
	if (MAIL_ENABLED) {
		// an email stuck in "sending" for 10 minutes (page closed mid-send) goes back to the queue
		$pdo->prepare("UPDATE email_queue SET status = 'pending' WHERE status = 'sending' AND claimed_at < (NOW() - INTERVAL 10 MINUTE)")->execute();

		$prep = $pdo->prepare("SELECT ID FROM email_queue WHERE status = 'pending' ORDER BY ID LIMIT " . (int) MAIL_BATCH_SIZE);
		$prep->execute();
		$claim = $pdo->prepare("UPDATE email_queue SET status = 'sending', claimed_at = NOW(), attempts = attempts + 1 WHERE ID = ? AND status = 'pending'");
		$load = $pdo->prepare("SELECT * FROM email_queue WHERE ID = ?");
		$done = $pdo->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW(), last_error = NULL WHERE ID = ?");
		$retry = $pdo->prepare("UPDATE email_queue SET status = IF(attempts >= ?, 'failed', 'pending'), last_error = ? WHERE ID = ?");

		foreach ($prep->fetchAll(PDO::FETCH_COLUMN) as $id) {
			// claim it first, so two open tabs never send the same email twice
			$claim->execute([$id]);
			if ($claim->rowCount() !== 1) {
				continue;
			}
			$load->execute([$id]);
			$row = $load->fetch();
			$result = send_mail_now($row['to_email'], $row['to_name'], $row['subject'], $row['body_html'], $row['body_text']);
			if ($result === true) {
				$done->execute([$id]);
				$sent++;
			} else {
				$retry->execute([MAIL_MAX_ATTEMPTS, mb_substr((string) $result, 0, 500), $id]);
				$failed++;
			}
		}
	}
	// housekeeping: old read notifications and sent emails (RETENTION_MONTHS from dbconn.php)
	if ($cleanup) {
		$months = (int) RETENTION_MONTHS;
		$pdo->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < (NOW() - INTERVAL $months MONTH)")->execute();
		$pdo->prepare("DELETE FROM email_queue WHERE status = 'sent' AND sent_at < (NOW() - INTERVAL $months MONTH)")->execute();
	}
	return ['sent' => $sent, 'failed' => $failed];
}

if ($isCli) {
	$r = notif_send_queued($pdo, true);
	echo "Sent: {$r['sent']}, failed: {$r['failed']}\n";
	exit();
}

// ---------- AJAX ----------
if ($action !== '') {
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	if (!isset($_SESSION['ID'])) {
		http_response_code(401);
		echo json_encode(['error' => 'not_logged_in']);
		exit();
	}
	$accId = (int) $_SESSION['ID'];

	if ($action === 'fetch') {
		// read-only: release the session so other pages don't wait
		session_write_close();
		$after = max(0, (int) ($_GET['after'] ?? 0));

		$prep = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE acc_id = ? AND is_read = 0");
		$prep->execute([$accId]);
		$unread = (int) $prep->fetchColumn();

		// age in seconds is worked out by MySQL itself, so PHP's and MySQL's time zones can't disagree
		$cols = "ID, type, title, message, link, is_read, created_at, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age";
		$prep = $pdo->prepare("SELECT $cols FROM notifications WHERE acc_id = ? ORDER BY ID DESC LIMIT " . (int) NOTIF_LIST_LIMIT);
		$prep->execute([$accId]);
		$items = $prep->fetchAll();

		$fresh = [];
		if ($after > 0) {
			$prep = $pdo->prepare("SELECT $cols FROM notifications WHERE acc_id = ? AND ID > ? AND is_read = 0 ORDER BY ID LIMIT 5");
			$prep->execute([$accId, $after]);
			$fresh = $prep->fetchAll();
		}

		$prep = $pdo->prepare("SELECT COALESCE(MAX(ID), 0) FROM notifications WHERE acc_id = ?");
		$prep->execute([$accId]);
		$latestId = (int) $prep->fetchColumn();

		$prep = $pdo->prepare("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'");
		$prep->execute();
		$waiting = (int) $prep->fetchColumn() > 0;

		$prepare = function (array $list) {
			foreach ($list as &$n) {
				$n['ID'] = (int) $n['ID'];
				$n['is_read'] = (int) $n['is_read'];
				$n['age'] = max(0, (int) $n['age']);
				$n['ago'] = notif_time_ago($n['created_at']);
			}
			return $list;
		};
		echo json_encode([
			'unread' => $unread,
			'latest_id' => $latestId,
			'items' => $prepare($items),
			'fresh' => $prepare($fresh),
			'emails_waiting' => $waiting,
		]);
		exit();
	}

	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);
		echo json_encode(['error' => 'post_only']);
		exit();
	}
	csrf_check();
	session_write_close();

	if ($action === 'mark_read') {
		if (!empty($_POST['all'])) {
			$prep = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE acc_id = ? AND is_read = 0");
			$prep->execute([$accId]);
		} else {
			// acc_id in the WHERE: nobody can mark someone else's notification
			$prep = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE ID = ? AND acc_id = ? AND is_read = 0");
			$prep->execute([(int) ($_POST['id'] ?? 0), $accId]);
		}
		$prep = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE acc_id = ? AND is_read = 0");
		$prep->execute([$accId]);
		echo json_encode(['ok' => true, 'unread' => (int) $prep->fetchColumn()]);
		exit();
	}

	if ($action === 'send_emails') {
		ignore_user_abort(true);
		set_time_limit(120);
		echo json_encode(notif_send_queued($pdo, mt_rand(1, 50) === 1));
		exit();
	}

	http_response_code(400);
	echo json_encode(['error' => 'unknown_action']);
	exit();
}

function notif_time_ago(string $datetime): string
{
	$diff = time() - strtotime($datetime);
	if ($diff < 60) {
		return 'just now';
	}
	foreach ([[86400 * 7, 0, ''], [86400, 86400, 'day'], [3600, 3600, 'hour'], [60, 60, 'min']] as [$limit, $unit, $word]) {
		if ($unit === 0 && $diff >= $limit) {
			return date('M j, Y', strtotime($datetime));
		}
		if ($unit > 0 && $diff >= $limit) {
			$n = intdiv($diff, $unit);
			return $n . ' ' . $word . ($n > 1 ? 's' : '') . ' ago';
		}
	}
	return 'just now';
}

// ---------- email settings page ----------
if (!isset($_SESSION['ID'])) {
	header("location:index.php");
	exit();
}
$accId = (int) $_SESSION['ID'];
$redirects = [
	'admin'               => 'admin/index.php',
	'user'                => 'user/index.php',
	'barangay_captain'    => 'head_officer/index.php',
	'environment_officer' => 'environment_officer/index.php',
	'health_officer'      => 'health_officer/index.php',
	'secretary'           => 'secretary/index.php',
];
$prep = $pdo->prepare("SELECT firstname, lastname, status, email, email_notifications FROM accounts WHERE ID = ?");
$prep->execute([$accId]);
$acc = $prep->fetch();
if (!$acc) {
	header("location:index.php");
	exit();
}
$back = $redirects[$acc['status']] ?? 'index.php';
$email = $acc['email'] ?? '';
$enabled = (bool) $acc['email_notifications'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_check();
	if (isset($_POST['save'])) {
		$email = trim($_POST['email'] ?? '');
		// residents give their email when registering; they can only add one here if their account has none
		if ($acc['status'] === 'user' && ($acc['email'] ?? '') !== '') {
			$email = $acc['email'];
		}
		$enabled = isset($_POST['email_notifications']);
		if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255)) {
			$error = "Please enter a valid email address.";
		} else {
			$prep = $pdo->prepare("UPDATE accounts SET email = ?, email_notifications = ? WHERE ID = ?");
			$prep->execute([$email === '' ? null : $email, $enabled ? 1 : 0, $accId]);
			$success = "Saved.";
		}
	} elseif (isset($_POST['test']) && $acc['status'] !== 'user') {   // residents only receive emails: no test button for them
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$error = "Save an email address first.";
		} elseif (!MAIL_ENABLED) {
			$error = "Email sending isn't set up yet. An admin needs to enter the sender Gmail under Admin > Email Settings.";
		} else {
			$result = send_mail_now(
				$email,
				trim($acc['firstname'] . ' ' . $acc['lastname']),
				'[' . MAIL_FROM_NAME . '] Test email',
				'<p>This is a test email from ' . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . '. Email notifications are working.</p>',
				"This is a test email from " . APP_NAME . ". Email notifications are working."
			);
			if ($result === true) {
				$success = "Test email sent to " . $email . ". Check your inbox (and Spam).";
			} else {
				$error = "The test email could not be sent: " . $result;
			}
		}
	}
}
$e = function ($s) {
	return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};

// Show this page inside the user's own role layout (same sidebar and look as acc.php).
// <base> makes the sidebar's links (index.php, ../assets/...) work from the role folder.
$layouts = [
	'user'                => ['user', 'side_start.php', 'side_end.php', ['barangay', 'sidebar', 'user']],
	'secretary'           => ['secretary', 'sidebar.php', 'sidebar_end.php', ['barangay', 'sidebar', 'officer', 'user']],
	'health_officer'      => ['health_officer', 'sidebar.php', 'sidebar_end.php', ['barangay', 'sidebar', 'officer', 'user']],
	'environment_officer' => ['environment_officer', 'sidebar.php', 'sidebar_end.php', ['barangay', 'sidebar', 'officer', 'user']],
	'barangay_captain'    => ['head_officer', 'sidebar.php', 'sidebar_end.php', ['barangay', 'sidebar', 'officer', 'user']],
	'admin'               => ['admin', 'admin_sidebar.php', 'admin_sidebar_end.php', ['barangay', 'sidebar', 'user', 'admin']],
];
[$folder, $sideStart, $sideEnd, $styles] = $layouts[$acc['status']] ?? $layouts['user'];
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/' . $folder . '/';
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<base href="<?php echo $e($base); ?>">
	<title>Email Notifications</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<?php foreach ($styles as $css) { ?>
	<link rel="stylesheet" href="../assets/css/<?php echo $css; ?>.css">
	<?php } ?>
</head>

<body class="page-account">
	<?php
	$pageWidth = 'wide';
	$active = '';
	chdir(__DIR__ . '/' . $folder);   // so the sidebar's own includes ("../dbconn.php") still work
	include $sideStart;
	?>

	<div class="account-wrap">

		<?php if ($folder != 'user') { ?>
			<div class="account-header">
				<h1>Email Notifications</h1>
			</div>
		<?php } ?>

		<div class="account-card">
			<?php if ($folder == 'user') { ?>
				<h1>Email Notifications</h1>
			<?php } ?>

			<?php if ($error !== '') { ?>
				<div class="alert alert-danger m-3"><?php echo $e($error); ?></div>
			<?php } ?>
			<?php if ($success !== '') { ?>
				<div class="alert alert-success m-3"><?php echo $e($success); ?></div>
			<?php } ?>

			<form method="post" action="../notifications.php">
				<?php echo csrf_field(); ?>
				<table class="account-table notif-settings">
					<tr>
						<th><label for="email">Email Address:</label></th>
						<td>
							<?php if ($acc['status'] === 'user' && ($acc['email'] ?? '') !== '') { ?>
								<?php echo $e($acc['email']); ?>
								<div class="form-text">The email you registered with. Updates about your complaints are sent here.</div>
							<?php } else { ?>
							<input type="email" class="form-control" id="email" name="email" value="<?php echo $e($email); ?>" placeholder="e.g. marie.santos@gmail.com" maxlength="255">
							<div class="form-text">Updates about your complaints and tasks are sent here. Leave it empty to get notifications in the system only.</div>
							<?php } ?>
						</td>
					</tr>
					<tr>
						<th><label for="email_notifications">Email Notifications:</label></th>
						<td>
							<div class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="email_notifications" name="email_notifications" <?php echo $enabled ? 'checked' : ''; ?>>
								<label class="form-check-label" for="email_notifications">Send me notifications by email</label>
							</div>
						</td>
					</tr>
				</table>

				<div class="account-actions">
					<div class="left-actions">
						<button type="submit" name="save" class="edit-btn">Save</button>
						<?php if ($acc['status'] !== 'user') { ?>
						<button type="submit" name="test" class="back-btn" formnovalidate>Send a test email</button>
						<?php } ?>
						<a href="index.php" class="back-btn">Back</a>
					</div>
				</div>
			</form>

		</div>
	</div>

	<?php include $sideEnd; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>

</html>
