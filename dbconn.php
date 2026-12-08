<?php 
	date_default_timezone_set('Asia/Manila');
	$host = "localhost";
	$user = "barangay_app";
	$pass = 'P@$$w0rd';
	$db = "service_monitoring";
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

	// ============================================================
	// [NOTIFICATIONS] added: everything below is new.
	// Settings and functions for in-app (bell) and email notifications.
	// It lives here because every page already includes dbconn.php,
	// so notify_user() / notify_role() / notif_bell() work on any page.
	// ============================================================

	// The full address of the site, ending with a slash (used for links in emails).
	// Worked out automatically from the address in the browser, so it is right on
	// localhost, on 192.168.x.x (phone testing) and on a real domain. No need to edit.
	$notifUrl = 'http://localhost/barangay11/';   // only used when there is no browser (Task Scheduler)
	if (!empty($_SERVER['HTTP_HOST']) && preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $_SERVER['HTTP_HOST'])) {
		$notifPath = '/';
		$notifDocRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
		$notifHere = realpath(__DIR__);
		if ($notifDocRoot && $notifHere && stripos($notifHere, $notifDocRoot) === 0) {
			$notifSub = trim(str_replace('\\', '/', substr($notifHere, strlen($notifDocRoot))), '/');
			$notifPath = $notifSub === '' ? '/' : '/' . $notifSub . '/';
		}
		$notifHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
		$notifUrl = ($notifHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $notifPath;
	}
	define('APP_URL', $notifUrl);
	define('APP_NAME', 'Barangay Camp 7: Service Monitoring System');
	define('NOTIF_POLL_SECONDS', 10);   // how often the bell checks for new notifications
	define('NOTIF_LIST_LIMIT', 15);     // how many the bell dropdown lists

	// Email (Gmail SMTP). The sender Gmail and its App Password are typed in by the admin
	// on admin/email_settings.php and saved in the mail_settings table, so this file
	// never has to be edited. The table is created automatically the first time.
	$notifMail = ['enabled' => 0, 'gmail' => '', 'app_password' => '', 'from_name' => 'Barangay Camp 7'];
	try {
		$notifRow = $pdo->query("SELECT enabled, gmail, app_password, from_name FROM mail_settings WHERE ID = 1")->fetch();
		if ($notifRow) {
			$notifMail = $notifRow;
		}
	} catch (PDOException $notifEx) {
		// table missing: try to create it. The app's MySQL user may not be allowed to
		// (no CREATE permission); then email just stays off until the SQL is run in phpMyAdmin.
		try { $pdo->exec("CREATE TABLE IF NOT EXISTS mail_settings (
			ID TINYINT NOT NULL PRIMARY KEY,
			enabled TINYINT(1) NOT NULL DEFAULT 1,
			gmail VARCHAR(255) NOT NULL DEFAULT '',
			app_password VARCHAR(255) NOT NULL DEFAULT '',
			from_name VARCHAR(100) NOT NULL DEFAULT 'Barangay Camp 7',
			updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (PDOException $notifEx2) { }
	}
	define('MAIL_ENABLED', $notifMail['enabled'] && $notifMail['gmail'] !== '' && $notifMail['app_password'] !== '');
	define('MAIL_HOST', 'smtp.gmail.com');
	define('MAIL_PORT', 587);           // 587 = STARTTLS
	define('MAIL_SECURE', 'tls');
	define('MAIL_USERNAME', $notifMail['gmail']);
	define('MAIL_PASSWORD', $notifMail['app_password']);
	define('MAIL_FROM', $notifMail['gmail']);
	define('MAIL_FROM_NAME', $notifMail['from_name'] !== '' ? $notifMail['from_name'] : 'Barangay Camp 7');
	define('MAIL_BATCH_SIZE', 5);       // emails sent each time the queue runs
	define('MAIL_MAX_ATTEMPTS', 3);     // tries before giving up on one email

	// Only paths inside the site are allowed as links (no "http://..." or "//...").
	function notif_clean_link(?string $link): ?string
	{
		if ($link === null || $link === '') {
			return null;
		}
		$link = ltrim($link, '/');
		if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $link) || strpos($link, '\\') !== false || strpos($link, '..') !== false) {
			return null;
		}
		return $link;
	}

	// One notification for one account. $link is a path from the project root, e.g. 'user/index.php'.
	function notify_user(PDO $pdo, int $accId, string $type, string $title, string $message, ?string $link = null, bool $sendEmail = true): void
	{
		$link = notif_clean_link($link);
		$title = mb_substr($title, 0, 150);
		$message = mb_substr($message, 0, 500);

		$prep = $pdo->prepare("INSERT INTO notifications (acc_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
		$prep->execute([$accId, $type, $title, $message, $link]);

		if ($sendEmail && MAIL_ENABLED) {
			$prep = $pdo->prepare("SELECT firstname, lastname, email, email_notifications FROM accounts WHERE ID = ?");
			$prep->execute([$accId]);
			$acc = $prep->fetch();
			if ($acc && $acc['email_notifications'] && filter_var($acc['email'], FILTER_VALIDATE_EMAIL)) {
				queue_email($pdo, $acc['email'], trim($acc['firstname'] . ' ' . $acc['lastname']), $title, $message, $link);
			}
		}
	}

	// The same notification for everyone with a role (or several), approved accounts only.
	// Example: notify_role($pdo, ['barangay_captain', 'secretary'], 'complaint_new', 'New complaint', '...', 'secretary/index.php');
	function notify_role(PDO $pdo, $roles, string $type, string $title, string $message, ?string $link = null, bool $sendEmail = true): void
	{
		$roles = array_values((array) $roles);
		if (count($roles) == 0) {
			return;
		}
		$marks = implode(',', array_fill(0, count($roles), '?'));
		$prep = $pdo->prepare("SELECT ID FROM accounts WHERE status IN ($marks) AND verification_status = 'approved'");
		$prep->execute($roles);
		foreach ($prep->fetchAll(PDO::FETCH_COLUMN) as $id) {
			notify_user($pdo, (int) $id, $type, $title, $message, $link, $sendEmail);
		}
	}

	// Notifies the resident who filed a complaint (complaints.acc_id).
	function notify_complaint_owner(PDO $pdo, int $complaintId, string $type, string $title, string $message, ?string $link = 'user/index.php', bool $sendEmail = true): void
	{
		$prep = $pdo->prepare("SELECT acc_id FROM complaints WHERE ID = ?");
		$prep->execute([$complaintId]);
		$accId = $prep->fetchColumn();
		if ($accId) {
			notify_user($pdo, (int) $accId, $type, $title, $message, $link, $sendEmail);
		}
	}

	// Adds an email to the queue (fast). notifications.php sends it in the background.
	function queue_email(PDO $pdo, string $toEmail, string $toName, string $subject, string $message, ?string $link = null): void
	{
		$e = function ($s) {
			return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
		};
		$url = $link !== null ? APP_URL . $link : APP_URL;
		$greeting = $toName !== '' ? "Hello " . $toName . "," : "Hello,";

		$html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222;max-width:560px">'
			. '<h2 style="color:#0d6efd;margin:0 0 12px">' . $e(APP_NAME) . '</h2>'
			. '<p>' . $e($greeting) . '</p>'
			. '<p><strong>' . $e($subject) . '</strong></p>'
			. '<p>' . nl2br($e($message)) . '</p>'
			. '<p><a href="' . $e($url) . '" style="display:inline-block;padding:10px 16px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:6px">Open the system</a></p>'
			. '<p style="color:#777;font-size:12px">This is an automatic message. You can turn email notifications off in the system under Email Notifications.</p>'
			. '</div>';
		$text = $greeting . "\n\n" . $subject . "\n\n" . $message . "\n\nOpen the system: " . $url . "\n\nThis is an automatic message.";

		$prep = $pdo->prepare("INSERT INTO email_queue (to_email, to_name, subject, body_html, body_text) VALUES (?, ?, ?, ?, ?)");
		$prep->execute([$toEmail, $toName, '[' . MAIL_FROM_NAME . '] ' . $subject, $html, $text]);
	}

	// Sends one email with PHPMailer (copy PHPMailer's "src" folder to PHPMailer/src in the project root).
	// Returns true when sent, or the error text.
	function send_mail_now(string $toEmail, string $toName, string $subject, string $html, string $text)
	{
		if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
			if (is_file(__DIR__ . '/vendor/autoload.php')) {
				require_once __DIR__ . '/vendor/autoload.php';
			} elseif (is_file(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
				require_once __DIR__ . '/PHPMailer/src/Exception.php';
				require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
				require_once __DIR__ . '/PHPMailer/src/SMTP.php';
			} else {
				return "PHPMailer is not installed (copy it to the PHPMailer folder).";
			}
		}
		$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
		try {
			$mail->isSMTP();
			$mail->Host = MAIL_HOST;
			$mail->Port = MAIL_PORT;
			$mail->SMTPAuth = MAIL_USERNAME !== '';
			$mail->Username = MAIL_USERNAME;
			$mail->Password = MAIL_PASSWORD;
			if (MAIL_SECURE === 'ssl') {
				$mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
			} elseif (MAIL_SECURE === 'tls') {
				$mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
			} else {
				$mail->SMTPSecure = '';
				$mail->SMTPAutoTLS = false;
			}
			$mail->Timeout = 15;
			$mail->CharSet = 'UTF-8';
			$mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
			$mail->addAddress($toEmail, $toName);
			$mail->isHTML(true);
			$mail->Subject = $subject;
			$mail->Body = $html;
			$mail->AltBody = $text;
			$mail->send();
			return true;
		} catch (\PHPMailer\PHPMailer\Exception $ex) {
			return $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $ex->getMessage();
		}
	}

	// Prints the notification bell (HTML and the AJAX script; its styles are in assets/css/barangay.css, section 16). In a role page's navbar:
	//   echo notif_bell();
	// $root = path from the page to the project root ('../' for admin/, user/, etc.).
	function notif_bell(string $root = '../'): string
	{
		if (!isset($_SESSION['ID'])) {
			return '';
		}
		require_once __DIR__ . '/csrf.php';
		$e = function ($s) {
			return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
		};
		$url = $root . 'notifications.php';
		ob_start();
?>
<div id="notif-root" class="notif-root" data-url="<?php echo $e($url); ?>" data-root="<?php echo $e($root); ?>" data-csrf="<?php echo $e(csrf_token()); ?>" data-poll="<?php echo (int) NOTIF_POLL_SECONDS; ?>">
	<button type="button" id="notif-bell" class="btn notif-bell" aria-label="Notifications" aria-expanded="false">
		<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zm.995-14.901a1 1 0 1 0-1.99 0A5.002 5.002 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901z" /></svg>
		<span id="notif-badge" class="notif-badge badge rounded-pill bg-danger d-none">0</span>
	</button>
	<div id="notif-panel" class="notif-panel card shadow d-none">
		<div class="card-header d-flex justify-content-between align-items-center py-2">
			<strong>Notifications</strong>
			<button type="button" id="notif-mark-all" class="btn btn-link btn-sm p-0">Mark all as read</button>
		</div>
		<div id="notif-list" class="notif-list list-group list-group-flush">
			<div class="text-muted small p-3 text-center">Loading...</div>
		</div>
		<div class="card-footer d-flex justify-content-between align-items-center py-2 small">
			<a href="<?php echo $e($url); ?>">Email notifications</a>
			<button type="button" id="notif-desktop" class="btn btn-link btn-sm p-0 d-none">Turn on pop-up alerts</button>
		</div>
	</div>
</div>
<div id="notif-toasts" class="notif-toasts" aria-live="polite"></div>
<script>
	// Real-time notifications with AJAX polling (plain JavaScript fetch, no libraries).
	(function () {
		var root = document.getElementById('notif-root');
		var url = root.dataset.url, siteRoot = root.dataset.root, csrf = root.dataset.csrf;
		var pollMs = Math.max(3, parseInt(root.dataset.poll, 10) || 10) * 1000;
		var bell = document.getElementById('notif-bell'), badge = document.getElementById('notif-badge');
		var panel = document.getElementById('notif-panel'), list = document.getElementById('notif-list');
		var toasts = document.getElementById('notif-toasts'), desktopBtn = document.getElementById('notif-desktop');
		var originalTitle = document.title, lastId = 0, firstLoad = true, timer = null, stopped = false, queueRunning = false;

		function post(fields) {
			var body = new FormData();
			body.append('csrf', csrf);
			for (var k in fields) { body.append(k, fields[k]); }
			return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' });
		}

		function poll() {
			clearTimeout(timer);
			fetch(url + '?action=fetch&after=' + lastId, { credentials: 'same-origin', cache: 'no-store' })
				.then(function (res) {
					if (res.status === 401) { stopped = true; throw new Error('logged out'); }
					if (!res.ok) { throw new Error('HTTP ' + res.status); }
					return res.json();
				})
				.then(function (data) {
					setUnread(data.unread);
					renderList(data.items);
					if (!firstLoad) { data.fresh.forEach(showPopup); }
					lastId = Math.max(lastId, data.latest_id);
					firstLoad = false;
					if (data.emails_waiting) { sendEmails(); }
				})
				.catch(function () { })
				.then(function () {
					if (!stopped) { timer = setTimeout(poll, document.hidden ? 60000 : pollMs); }
				});
		}

		// sends waiting emails in the background; the page doesn't wait for it
		function sendEmails() {
			if (queueRunning) { return; }
			queueRunning = true;
			post({ action: 'send_emails' }).catch(function () { }).then(function () { queueRunning = false; });
		}

		function markRead(id) {
			var f = id ? { action: 'mark_read', id: id } : { action: 'mark_read', all: '1' };
			return post(f).then(function (res) { return res.ok ? res.json() : null; })
				.then(function (data) { if (data) { setUnread(data.unread); } })
				.catch(function () { });
		}

		function setUnread(n) {
			badge.textContent = n > 99 ? '99+' : n;
			badge.classList.toggle('d-none', n <= 0);
			document.title = n > 0 ? '(' + n + ') ' + originalTitle : originalTitle;
		}

		function el(tag, cls, text) {
			var x = document.createElement(tag);
			x.className = cls;
			if (text !== undefined) { x.textContent = text; } // textContent: no HTML injection
			return x;
		}

		// "15 seconds ago", "3 minutes ago", "2 hours ago"... counted from the server's own clock
		function timeAgo(secs) {
			secs = Math.max(0, Math.floor(secs));
			var units = [[86400, 'day'], [3600, 'hour'], [60, 'minute'], [1, 'second']];
			if (secs < 5) { return 'just now'; }
			if (secs >= 86400 * 7) { return new Date(Date.now() - secs * 1000).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); }
			for (var i = 0; i < units.length; i++) {
				if (secs >= units[i][0]) {
					var n = Math.floor(secs / units[i][0]);
					return n + ' ' + units[i][1] + (n > 1 ? 's' : '') + ' ago';
				}
			}
			return 'just now';
		}
		function tickAges() {
			var els = document.querySelectorAll('#notif-list .notif-ago[data-born]');
			for (var i = 0; i < els.length; i++) {
				els[i].textContent = timeAgo((Date.now() - Number(els[i].getAttribute('data-born'))) / 1000);
			}
		}
		setInterval(tickAges, 1000);

		function renderList(items) {
			list.textContent = '';
			if (!items.length) {
				list.appendChild(el('div', 'text-muted small p-3 text-center', 'No notifications yet.'));
				return;
			}
			items.forEach(function (n) {
				var item = el('div', 'list-group-item notif-item' + (n.is_read ? '' : ' unread'));
				item.appendChild(el('div', 'notif-title', n.title));
				item.appendChild(el('div', 'notif-msg', n.message));
				var ago = el('div', 'notif-ago', timeAgo(n.age));
				ago.setAttribute('data-born', Date.now() - n.age * 1000);   // live counter, see tickAges()
				item.appendChild(ago);
				item.addEventListener('click', function () { openNotification(n); });
				list.appendChild(item);
			});
		}

		function openNotification(n) {
			var go = function () { if (n.link) { window.location.href = siteRoot + n.link; } else { poll(); } };
			if (n.is_read) { go(); return; }
			n.is_read = 1;
			markRead(n.ID).then(go);
		}

		function showPopup(n) {
			var t = el('div', 'notif-toast');
			t.appendChild(el('div', 'notif-title', n.title));
			t.appendChild(el('div', 'notif-msg', n.message));
			t.addEventListener('click', function () { t.remove(); openNotification(n); });
			toasts.appendChild(t);
			setTimeout(function () { t.remove(); }, 8000);
			if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
				var sys = new Notification(n.title, { body: n.message, tag: 'notif-' + n.ID });
				sys.onclick = function () { window.focus(); openNotification(n); };
			}
		}

		function togglePanel(open) {
			var show = open !== undefined ? open : panel.classList.contains('d-none');
			panel.classList.toggle('d-none', !show);
			bell.setAttribute('aria-expanded', show ? 'true' : 'false');
			if (show) {
				// open to the right instead when the bell is near the left edge
				panel.style.left = ''; panel.style.right = '';
				var pr = panel.getBoundingClientRect(); if (pr.left < 8) { panel.style.right = (pr.left - 8) + 'px'; }
				poll();
			}
		}

		bell.addEventListener('click', function (ev) { ev.stopPropagation(); togglePanel(); });
		panel.addEventListener('click', function (ev) { ev.stopPropagation(); });
		document.addEventListener('click', function () { togglePanel(false); });
		document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { togglePanel(false); } });
		document.getElementById('notif-mark-all').addEventListener('click', function () { markRead(0).then(poll); });
		if ('Notification' in window && Notification.permission === 'default') {
			desktopBtn.classList.remove('d-none');
			desktopBtn.addEventListener('click', function () {
				Notification.requestPermission().then(function () { desktopBtn.classList.add('d-none'); });
			});
		}
		document.addEventListener('visibilitychange', function () { if (!document.hidden && !stopped) { poll(); } });
		poll();
	})();
</script>
<?php
		return ob_get_clean();
	}

	// ---------- Complaint alerts (used by the role pages) ----------

	// Which folder/page each department's officer uses, and the captain's page.
	function notif_complaint_links(string $department): array
	{
		$d = urlencode($department);
		$map = [
			'Katarungang Pambarangay' => ['secretary', 'secretary/manage_complaints.php?department=' . $d],
			'Health and Sanitation'   => ['health_officer', 'health_officer/complaints.php'],
			'Environment'             => ['environment_officer', 'environment_officer/complaints.php']
		];
		return [
			'role' => $map[$department][0] ?? null,
			'officer_link' => $map[$department][1] ?? null,
			'captain_link' => 'head_officer/manage_complaints.php?department=' . $d
		];
	}

	// A resident filed a new complaint: tell the captain and that department's officer(s).
	function notify_new_complaint(PDO $pdo, int $complaintId): void
	{
		$prep = $pdo->prepare("SELECT reference_no, department, category FROM complaints WHERE ID = ?");
		$prep->execute([$complaintId]);
		$c = $prep->fetch();
		if (!$c) {
			return;
		}
		$links = notif_complaint_links($c['department']);
		$title = 'New complaint ' . ($c['reference_no'] ?: '#' . $complaintId);
		$message = 'A resident filed a new ' . $c['category'] . ' complaint for ' . $c['department'] . '.';

		notify_role($pdo, 'barangay_captain', 'complaint_new', $title, $message, $links['captain_link']);
		if ($links['role'] !== null) {
			notify_role($pdo, $links['role'], 'complaint_new', $title, $message, $links['officer_link']);
		}
	}

	// An officer saved a complaint. $before is the complaint row loaded BEFORE the update.
	// Sends ONE message to the resident (status, remarks and new photos together),
	// and tells a newly assigned officer (not when they assigned themselves).
	function notify_complaint_update(PDO $pdo, array $before, string $newStatus, ?string $newRemarks, $newAssigned, int $photoCount = 0): void
	{
		$ref = $before['reference_no'] ?: ('#' . $before['ID']);
		$me = (int) ($_SESSION['ID'] ?? 0);

		$parts = [];
		if ($newStatus !== $before['status']) {
			$parts[] = 'Status changed from ' . $before['status'] . ' to ' . $newStatus . '.';
		}
		if ($newRemarks !== null && $newRemarks !== (string) $before['officer_remarks']) {
			$parts[] = 'Remarks: ' . $newRemarks;
		}
		if ($photoCount > 0) {
			$parts[] = $photoCount . ' new photo' . ($photoCount > 1 ? 's were' : ' was') . ' added showing progress.';
		}
		if (count($parts) > 0 && (int) $before['acc_id'] !== $me) {
			$title = $newStatus !== $before['status'] ? 'Complaint ' . $ref . ': ' . $newStatus : 'Update on complaint ' . $ref;
			notify_user($pdo, (int) $before['acc_id'], 'complaint_update', $title, implode("\n", $parts), 'user/index.php');
		}

		if ($newAssigned !== null && (int) $newAssigned !== (int) $before['assigned_to'] && (int) $newAssigned !== $me) {
			$links = notif_complaint_links($before['department']);
			notify_user($pdo, (int) $newAssigned, 'complaint_assigned', 'Complaint ' . $ref . ' assigned to you',
				'You were assigned a ' . $before['category'] . ' complaint (' . $before['department'] . ').', $links['officer_link']);
		}
	}

	// The resident said the complaint was NOT resolved, so it was reopened.
	function notify_complaint_reopened(PDO $pdo, int $complaintId): void
	{
		$prep = $pdo->prepare("SELECT reference_no, department, assigned_to FROM complaints WHERE ID = ?");
		$prep->execute([$complaintId]);
		$c = $prep->fetch();
		if (!$c) {
			return;
		}
		$links = notif_complaint_links($c['department']);
		$title = 'Complaint ' . ($c['reference_no'] ?: '#' . $complaintId) . ' was reopened';
		$message = 'The resident said the problem is not resolved. The complaint is back to Under Investigation.';

		if ($c['assigned_to']) {
			notify_user($pdo, (int) $c['assigned_to'], 'complaint_reopened', $title, $message, $links['officer_link']);
		}
		notify_role($pdo, 'barangay_captain', 'complaint_reopened', $title, $message, $links['captain_link']);
	}

	// [NOTIFICATIONS] end of added code
?>