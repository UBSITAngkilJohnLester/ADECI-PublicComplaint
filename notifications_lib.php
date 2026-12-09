<?php
	// ============================================================
	// [NOTIFICATIONS] New file. In-app (bell) notifications only, no email.
	// Real time: the bell asks notifications.php every few seconds with XMLHttpRequest,
	// and notifications.php answers in XML. Each check also:
	//   - turns complaint changes into notifications (notif_watch() below), so the
	//     complaint pages themselves don't need any notify_...() calls, and
	//   - reloads the page content when complaints changed (live dashboards).
	// The officers' bell is added to their pages automatically (notif_auto_bell() at the
	// bottom), so the sidebars don't need an extra line either.
	// Nothing here changes dbconn.php: pages that show the bell or send a
	// notification load this file with one line after their dbconn.php line:
	//   require_once __DIR__ . "/../notifications_lib.php";
	// ============================================================
	if (!isset($pdo)) {
		require_once __DIR__ . "/dbconn.php";
	}
	if (defined('NOTIF_LIB_LOADED')) {
		return;
	}
	define('NOTIF_LIB_LOADED', true);
	define('NOTIF_POLL_SECONDS', 5);   // how often the bell checks for new notifications and complaint changes  [CHANGED] was 10, faster for live dashboards
	define('NOTIF_LIST_LIMIT', 15);     // how many the bell dropdown lists
	// roles whose pages get the bell added automatically (residents already have it in user/side_start.php)
	define('NOTIF_AUTO_BELL_ROLES', ['admin', 'barangay_captain', 'secretary', 'health_officer', 'environment_officer']);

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
	// ($sendEmail is accepted but ignored: email is not part of this version.)
	function notify_user(PDO $pdo, int $accId, string $type, string $title, string $message, ?string $link = null, bool $sendEmail = false): void
	{
		$link = notif_clean_link($link);
		$title = mb_substr($title, 0, 150);
		$message = mb_substr($message, 0, 500);

		$prep = $pdo->prepare("INSERT INTO notifications (acc_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
		$prep->execute([$accId, $type, $title, $message, $link]);
	}

	// The same notification for everyone with a role (or several), approved accounts only.
	// Example: notify_role($pdo, ['barangay_captain', 'secretary'], 'complaint_new', 'New complaint', '...', 'secretary/index.php');
	function notify_role(PDO $pdo, $roles, string $type, string $title, string $message, ?string $link = null, bool $sendEmail = false): void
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
	function notify_complaint_owner(PDO $pdo, int $complaintId, string $type, string $title, string $message, ?string $link = 'user/index.php', bool $sendEmail = false): void
	{
		$prep = $pdo->prepare("SELECT acc_id FROM complaints WHERE ID = ?");
		$prep->execute([$complaintId]);
		$accId = $prep->fetchColumn();
		if ($accId) {
			notify_user($pdo, (int) $accId, $type, $title, $message, $link, $sendEmail);
		}
	}



	// Prints the notification bell (HTML and the XMLHttpRequest script; its styles are already in assets/css/barangay.css, section 16). In a role page's navbar:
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
		<div class="card-footer d-flex justify-content-end align-items-center py-2 small">
			<button type="button" id="notif-desktop" class="btn btn-link btn-sm p-0 d-none">Turn on pop-up alerts</button>
		</div>
	</div>
</div>
<div id="notif-toasts" class="notif-toasts" aria-live="polite"></div>
<style>
	/* pop-up card for a new notification (extra parts; the card itself is .notif-toast in barangay.css) */
	.notif-toasts .notif-toast { position: relative; width: 320px; max-width: calc(100vw - 32px); padding: .75rem 1rem .6rem; }
	.notif-toast .notif-toast-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .25rem; }
	.notif-toast .notif-toast-label { font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--gold-dark, #9a7400); }
	/* !important: the page's own button styles must not turn the x into a big navy button */
	.notif-toasts .notif-toast .notif-toast-close { background: transparent !important; border: 0 !important; padding: 0 .25rem !important; margin: 0 !important; width: auto !important; height: auto !important; min-width: 0 !important; min-height: 0 !important; font-size: 1.35rem !important; line-height: 1 !important; color: var(--muted, #6c757d) !important; box-shadow: none !important; border-radius: 4px !important; cursor: pointer; }
	.notif-toasts .notif-toast .notif-toast-close:hover { color: var(--ink, #222) !important; background: rgba(0, 0, 0, .06) !important; }
	.notif-toast .notif-title { font-weight: 700; color: var(--navy, #0b2a5b); margin-bottom: .15rem; }
	.notif-toast .notif-msg { font-size: .92rem; white-space: pre-line; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; }
	.notif-toast .notif-toast-foot { display: flex; justify-content: space-between; align-items: center; margin-top: .4rem; font-size: .8rem; color: var(--muted, #6c757d); }
	.notif-toast .notif-toast-view { font-weight: 600; color: var(--link, #0d6efd); }
</style>
<script>
	// Real-time notifications: XMLHttpRequest polling, the server answers in XML (no libraries).
	(function () {
		var root = document.getElementById('notif-root');
		var url = root.dataset.url, siteRoot = root.dataset.root, csrf = root.dataset.csrf;
		var pollMs = Math.max(3, parseInt(root.dataset.poll, 10) || 10) * 1000;
		var bell = document.getElementById('notif-bell'), badge = document.getElementById('notif-badge');
		var panel = document.getElementById('notif-panel'), list = document.getElementById('notif-list');
		var toasts = document.getElementById('notif-toasts'), desktopBtn = document.getElementById('notif-desktop');
		var originalTitle = document.title, lastId = 0, firstLoad = true, timer = null, stopped = false;
		var dataVersion = null;   // [NOTIFICATIONS] live dashboards: last seen fingerprint of the complaints data
		// which notifications already got a pop-up in this browser tab, so they don't pop up again on every page
		var seen = [];
		try { seen = JSON.parse(sessionStorage.getItem('notifPopupSeen') || '[]'); } catch (e) { seen = []; }
		function notSeen(n) { return seen.indexOf(n.ID) === -1; }

		// one XMLHttpRequest; done(request) runs when the answer arrives (or with null when it fails)
		function ajax(method, address, body, done) {
			var req = new XMLHttpRequest();
			req.open(method, address, true);
			req.onload = function () { done(req); };
			req.onerror = function () { done(null); };
			req.send(body);
		}
		function post(fields, done) {
			var body = new FormData();
			body.append('csrf', csrf);
			for (var k in fields) { body.append(k, fields[k]); }
			ajax('POST', url, body, done);
		}
		// reads the <notification> elements inside an XML element into plain objects
		function readList(parent) {
			var out = [];
			if (!parent) { return out; }
			var nodes = parent.getElementsByTagName('notification');
			for (var i = 0; i < nodes.length; i++) {
				var n = nodes[i];
				var text = function (tag) { var t = n.getElementsByTagName(tag)[0]; return t ? t.textContent : ''; };
				out.push({
					ID: parseInt(n.getAttribute('id'), 10),
					type: n.getAttribute('type'),
					is_read: parseInt(n.getAttribute('read'), 10),
					age: parseInt(n.getAttribute('age'), 10),
					title: text('title'),
					message: text('message'),
					link: text('link') || null
				});
			}
			return out;
		}

		function poll() {
			clearTimeout(timer);
			// the time at the end stops the browser from answering from its cache
			ajax('GET', url + '?action=fetch' + (firstLoad ? '' : '&after=' + lastId) + '&_=' + Date.now(), null, function (req) {
				try {
					if (req && req.status === 401) { stopped = true; return; }
					var xml = req && req.status === 200 ? req.responseXML : null;
					var top = xml ? xml.getElementsByTagName('notifications')[0] : null;
					if (!top) { return; }
					var data = {
						unread: parseInt(top.getAttribute('unread'), 10) || 0,
						latest_id: parseInt(top.getAttribute('latest_id'), 10) || 0,
						version: top.getAttribute('version'),
						items: readList(top.getElementsByTagName('items')[0]),
						fresh: readList(top.getElementsByTagName('fresh')[0])
					};
					setUnread(data.unread);
					renderList(data.items);
					if (firstLoad) {
						// on opening a page: pop up the unread ones not shown yet (at most 3, oldest first)
						var waiting = data.items.filter(function (n) { return !n.is_read && notSeen(n); });
						waiting.slice(0, 3).reverse().forEach(showPopup);
						waiting.slice(3).forEach(function (n) { seen.push(n.ID); });   // older ones stay in the bell list only
					} else {
						data.fresh.filter(notSeen).forEach(showPopup);
						if (data.fresh.length) { refreshPage(); }
						else if (data.version && dataVersion && data.version !== dataVersion) { refreshPage(); }   // [NOTIFICATIONS] any complaint change, even with no notification for me
					}
					if (data.version) { dataVersion = data.version; }   // [NOTIFICATIONS] live dashboards
					lastId = Math.max(lastId, data.latest_id);
					firstLoad = false;
				} catch (e) { }
				finally {
					if (!stopped) { timer = setTimeout(poll, document.hidden ? 60000 : pollMs); }
				}
			});
		}


		function markRead(id, then) {
			var f = id ? { action: 'mark_read', id: id } : { action: 'mark_read', all: '1' };
			post(f, function (req) {
				var r = req && req.status === 200 && req.responseXML ? req.responseXML.getElementsByTagName('result')[0] : null;
				if (r) { setUnread(parseInt(r.getAttribute('unread'), 10) || 0); }
				if (then) { then(); }
			});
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
			markRead(n.ID, go);
		}

		// A new notification usually means the numbers or lists on this page changed (new complaint,
		// new status...). So the page content is loaded again in the background and swapped in,
		// without reloading the page. Works on every page that has the bell, nothing to add per page.
		// It is skipped while someone is typing in a form, so nothing they entered is lost.
		var formTouched = false;
		document.addEventListener('input', function (ev) {
			if (ev.target.closest && ev.target.closest('.main') && !ev.target.closest('#notif-root')) { formTouched = true; }
		});
		function isTyping() {
			var a = document.activeElement;
			return formTouched || (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && !(a.closest && a.closest('#notif-root')));
		}
		function keep(node) {
			return node.nodeType === 1 && (node.matches('.notif-corner, #notif-toasts, script, style') || node.querySelector('#notif-root'));
		}
		function refreshPage() {
			var main = document.querySelector('.main');
			if (!main || isTyping()) { return; }
			// pages with their own scripts in the content (photo viewer, "Updates" buttons, charts...) would lose
			// their click handlers if the content were swapped, so those pages are simply reloaded instead
			var ownScripts = Array.prototype.some.call(main.querySelectorAll('script'), function (sc) { return !sc.closest('.notif-corner, #notif-root'); });
			if (ownScripts) { window.location.reload(); return; }
			var here = window.location.href;
			ajax('GET', here + (here.indexOf('?') === -1 ? '?' : '&') + '_=' + Date.now(), null, function (req) {
				// skip on errors, and when the page sent us somewhere else (e.g. logged out)
				if (!req || req.status !== 200 || (req.responseURL && req.responseURL.split('?')[0] !== here.split('?')[0].split('#')[0]) || isTyping()) { return; }
				var fresh = new DOMParser().parseFromString(req.responseText, 'text/html').querySelector('.main');
				if (!fresh) { return; }
				var y = window.scrollY;
				Array.prototype.slice.call(main.childNodes).forEach(function (n) { if (!keep(n)) { main.removeChild(n); } });
				var first = main.firstChild;
				Array.prototype.slice.call(fresh.childNodes).forEach(function (n) {
					if (!keep(n)) { main.insertBefore(document.importNode(n, true), first); }
				});
				window.scrollTo(0, y);
			});
		}

		// small pop-up card: what the notification is, when, and a View link. Click it to open; x closes it.
		function showPopup(n) {
			seen.push(n.ID);
			try { sessionStorage.setItem('notifPopupSeen', JSON.stringify(seen.slice(-200))); } catch (e) { }
			var t = el('div', 'notif-toast');
			t.setAttribute('role', 'status');
			var head = el('div', 'notif-toast-head');
			head.appendChild(el('span', 'notif-toast-label', 'New notification'));
			var x = el('button', 'notif-toast-close', '\u00d7');
			x.type = 'button';
			x.setAttribute('aria-label', 'Close');
			x.addEventListener('click', function (ev) { ev.stopPropagation(); t.remove(); });
			head.appendChild(x);
			t.appendChild(head);
			t.appendChild(el('div', 'notif-title', n.title));
			t.appendChild(el('div', 'notif-msg', n.message));
			var foot = el('div', 'notif-toast-foot');
			foot.appendChild(el('span', '', timeAgo(n.age)));
			foot.appendChild(el('span', 'notif-toast-view', n.link ? 'View' : 'Mark as read'));
			t.appendChild(foot);
			t.addEventListener('click', function () { t.remove(); openNotification(n); });
			toasts.appendChild(t);
			// closes by itself after 10 seconds, but stays while the mouse is on it
			var hide = null;
			function later() { hide = setTimeout(function () { t.remove(); }, 10000); }
			t.addEventListener('mouseenter', function () { clearTimeout(hide); });
			t.addEventListener('mouseleave', later);
			later();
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
		document.getElementById('notif-mark-all').addEventListener('click', function () { markRead(0, poll); });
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


	// ---------- Real time: complaint changes become notifications ----------

	// A short fingerprint of the complaints data. It changes whenever a complaint is filed,
	// edited, resolved, reopened or deleted, a photo is added, or feedback is sent.
	function notif_data_version(PDO $pdo): string
	{
		$version = '';
		foreach ([
			"SELECT COUNT(*), COALESCE(MAX(ID), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', ID, status, department, category, priority, deadline, assigned_to, officer_remarks, date_responded, date_resolved, last_update))), 0) FROM complaints",
			"SELECT COUNT(*), COALESCE(MAX(ID), 0), COALESCE(SUM(CRC32(CONCAT_WS('|', ID, complaint_id, resolution_status))), 0) FROM feedback",
			"SELECT COUNT(*), COALESCE(MAX(ID), 0) FROM complaint_update_photos",
			"SELECT COUNT(*), COALESCE(MAX(ID), 0), COALESCE(SUM(verification_status = 'pending'), 0) FROM accounts",   // new registrations (for admin)
			"SELECT COUNT(*), COALESCE(MAX(reset_requested), '') FROM accounts WHERE reset_requested IS NOT NULL",   // password reset requests (for admin)  [NOTIFICATIONS]
		] as $sql) {
			try { $version .= implode(',', $pdo->query($sql)->fetch(PDO::FETCH_NUM)) . ';'; } catch (Exception $ex) { $version .= 'x;'; }
		}
		return md5($version);
	}

	// Compares the complaints with how they looked at the last check (table notif_watch) and
	// sends the notifications for what changed. Runs from notifications.php on every bell check,
	// but only does real work when the fingerprint above changed.
	// Its 2 small tables are created automatically the first time.
	function notif_watch(PDO $pdo, string $version): void
	{
		try {
			$meta = $pdo->query("SELECT k, v FROM notif_watch_meta")->fetchAll(PDO::FETCH_KEY_PAIR);
		} catch (Exception $ex) {
			$pdo->exec("CREATE TABLE IF NOT EXISTS notif_watch (
				complaint_id INT NOT NULL PRIMARY KEY,
				status VARCHAR(30) NULL,
				assigned_to INT NULL,
				remarks_hash CHAR(32) NOT NULL DEFAULT '',
				photos INT NOT NULL DEFAULT 0
			) ENGINE=InnoDB");
			$pdo->exec("CREATE TABLE IF NOT EXISTS notif_watch_meta (k VARCHAR(30) NOT NULL PRIMARY KEY, v VARCHAR(64) NOT NULL) ENGINE=InnoDB");
			$meta = [];
		}
		if (($meta['version'] ?? '') === $version) {
			return;   // nothing changed since the last check
		}
		// only one bell check at a time does this (several people can be online)
		if ((int) $pdo->query("SELECT GET_LOCK('notif_watch', 0)")->fetchColumn() !== 1) {
			return;
		}
		try {
			$meta = $pdo->query("SELECT k, v FROM notif_watch_meta")->fetchAll(PDO::FETCH_KEY_PAIR);
			if (($meta['version'] ?? '') === $version) {
				return;   // another check just did it
			}
			$seeded = isset($meta['seeded']);

			$rows = $pdo->query("SELECT c.ID, c.reference_no, c.department, c.category, c.status, c.assigned_to, c.officer_remarks, c.acc_id,
					(SELECT COUNT(*) FROM complaint_update_photos p WHERE p.complaint_id = c.ID) AS photos
				FROM complaints c")->fetchAll();
			$old = [];
			foreach ($pdo->query("SELECT * FROM notif_watch")->fetchAll() as $w) {
				$old[(int) $w['complaint_id']] = $w;
			}

			// feedback where the resident said "not resolved" (sent since the last check)
			$lastFeedback = (int) ($meta['feedback_id'] ?? 0);
			$maxFeedback = (int) $pdo->query("SELECT COALESCE(MAX(ID), 0) FROM feedback")->fetchColumn();
			$reopened = [];
			if ($seeded && $maxFeedback > $lastFeedback) {
				$prep = $pdo->prepare("SELECT DISTINCT complaint_id FROM feedback WHERE ID > ? AND resolution_status = 'no'");
				$prep->execute([$lastFeedback]);
				$reopened = array_map('intval', $prep->fetchAll(PDO::FETCH_COLUMN));
			}

			$save = $pdo->prepare("REPLACE INTO notif_watch (complaint_id, status, assigned_to, remarks_hash, photos) VALUES (?, ?, ?, ?, ?)");
			$seen = [];
			foreach ($rows as $c) {
				$id = (int) $c['ID'];
				$seen[$id] = true;
				$hash = md5((string) $c['officer_remarks']);
				$photos = (int) $c['photos'];
				$assigned = $c['assigned_to'] !== null ? (int) $c['assigned_to'] : null;
				$w = $old[$id] ?? null;

				if ($w === null) {
					// a complaint we haven't seen: new (but not one put back from the recycle bin)
					if ($seeded) {
						$prep = $pdo->prepare("SELECT COUNT(*) FROM complaint_activity_log WHERE complaint_id = ? AND activity_type = 'restoration'");
						try { $prep->execute([$id]); $restored = (int) $prep->fetchColumn() > 0; } catch (Exception $ex) { $restored = false; }
						if (!$restored) {
							notify_new_complaint($pdo, $id);
						}
					}
				} elseif ($w['status'] === 'Resolved' && $c['status'] !== 'Resolved' && !in_array($id, $reopened, true) && notif_said_not_resolved($pdo, $id)) {
					// reopened by "not resolved" feedback that replaced an earlier answer (same feedback row, so no new ID)
					$reopened[] = $id;
					notif_watch_changed($pdo, $c, $w, $hash, $photos, $assigned, true);
				} elseif ($w['status'] !== $c['status'] || $w['remarks_hash'] !== $hash || (int) $w['photos'] < $photos
					|| ($assigned !== null && $assigned !== ($w['assigned_to'] !== null ? (int) $w['assigned_to'] : null))) {
					notif_watch_changed($pdo, $c, $w, $hash, $photos, $assigned, in_array($id, $reopened, true));
				} else {
					continue;   // unchanged
				}
				$save->execute([$id, $c['status'], $assigned, $hash, $photos]);
			}

			foreach ($reopened as $id) {
				if (isset($seen[$id])) {
					notify_complaint_reopened($pdo, $id);
				}
			}

			// [NOTIFICATIONS] new feedback: tell the officer handling the complaint that a resident sent feedback
			// ("not resolved" feedback is skipped here because the reopened notice above already tells them)
			if ($seeded && $maxFeedback > $lastFeedback) {   // [NOTIFICATIONS]
				$prep = $pdo->prepare("SELECT DISTINCT complaint_id FROM feedback WHERE ID > ? AND resolution_status <> 'no'");   // [NOTIFICATIONS]
				$prep->execute([$lastFeedback]);   // [NOTIFICATIONS]
				foreach (array_map('intval', $prep->fetchAll(PDO::FETCH_COLUMN)) as $id) {   // [NOTIFICATIONS]
					if (isset($seen[$id]) && !in_array($id, $reopened, true)) {   // [NOTIFICATIONS]
						notify_feedback_received($pdo, $id);   // [NOTIFICATIONS]
					}   // [NOTIFICATIONS]
				}   // [NOTIFICATIONS]
			}   // [NOTIFICATIONS]

			// new registrations waiting for approval: tell the admin(s)
			$lastAccount = (int) ($meta['account_id'] ?? 0);
			$maxAccount = (int) $pdo->query("SELECT COALESCE(MAX(ID), 0) FROM accounts")->fetchColumn();
			if (isset($meta['account_id']) && $maxAccount > $lastAccount) {
				$prep = $pdo->prepare("SELECT ID, firstname, lastname, username FROM accounts WHERE ID > ? AND verification_status = 'pending' ORDER BY ID");
				$prep->execute([$lastAccount]);
				foreach ($prep->fetchAll() as $acc) {
					notify_role($pdo, 'admin', 'account_pending', 'New registration: ' . trim($acc['firstname'] . ' ' . $acc['lastname']),
						'@' . $acc['username'] . ' registered and is waiting for approval.', 'admin/pending_accounts.php');
				}
			}

			// [NOTIFICATIONS] password reset requests (Forgot Password): tell the admin(s)
			$lastReset = (string) ($meta['reset_at'] ?? '');   // [NOTIFICATIONS]
			$maxReset = (string) $pdo->query("SELECT COALESCE(MAX(reset_requested), '') FROM accounts")->fetchColumn();   // [NOTIFICATIONS]
			if (isset($meta['reset_at']) && $maxReset !== '' && $maxReset > $lastReset) {   // [NOTIFICATIONS]
				$prep = $pdo->prepare("SELECT username FROM accounts WHERE reset_requested IS NOT NULL AND reset_requested > ? ORDER BY reset_requested");   // [NOTIFICATIONS]
				$prep->execute([$lastReset === '' ? '1000-01-01 00:00:00' : $lastReset]);   // [NOTIFICATIONS]
				foreach ($prep->fetchAll(PDO::FETCH_COLUMN) as $username) {   // [NOTIFICATIONS]
					notify_role($pdo, 'admin', 'password_reset', 'Password reset request',   // [NOTIFICATIONS]
						'@' . $username . ' asked for a password reset.', 'admin/manage_accounts.php');   // [NOTIFICATIONS]
				}   // [NOTIFICATIONS]
			}   // [NOTIFICATIONS]

			// complaints that are gone (deleted) are forgotten
			$gone = array_diff(array_keys($old), array_keys($seen));
			if ($gone) {
				$pdo->exec("DELETE FROM notif_watch WHERE complaint_id IN (" . implode(',', array_map('intval', $gone)) . ")");
			}

			$setMeta = $pdo->prepare("REPLACE INTO notif_watch_meta (k, v) VALUES (?, ?)");
			$setMeta->execute(['version', $version]);
			$setMeta->execute(['feedback_id', (string) $maxFeedback]);
			$setMeta->execute(['account_id', (string) $maxAccount]);   // the first time only remembers the accounts already there
			$setMeta->execute(['reset_at', $maxReset]);   // [NOTIFICATIONS] the first time only remembers the reset requests already there
			$setMeta->execute(['seeded', '1']);   // the first run only remembers what is there, without notifying
		} finally {
			$pdo->query("SELECT RELEASE_LOCK('notif_watch')");
		}
	}

	// [NOTIFICATIONS] A resident sent feedback on a complaint: tell the officer handling it
	// (or that department's officers when nobody is assigned). Just says feedback was sent, no details.
	function notify_feedback_received(PDO $pdo, int $complaintId): void   // [NOTIFICATIONS]
	{   // [NOTIFICATIONS]
		$prep = $pdo->prepare("SELECT c.reference_no, c.department, c.assigned_to, a.status AS officer_role
			FROM complaints c LEFT JOIN accounts a ON a.ID = c.assigned_to WHERE c.ID = ?");   // [NOTIFICATIONS]
		$prep->execute([$complaintId]);   // [NOTIFICATIONS]
		$c = $prep->fetch();   // [NOTIFICATIONS]
		if (!$c) {   // [NOTIFICATIONS]
			return;   // [NOTIFICATIONS]
		}   // [NOTIFICATIONS]
		$pages = [   // [NOTIFICATIONS] each role's existing Feedback page
			'secretary' => 'secretary/feedback.php',
			'health_officer' => 'health_officer/feedback.php',
			'environment_officer' => 'environment_officer/feedback.php',
			'barangay_captain' => 'head_officer/admin_feedback.php'
		];   // [NOTIFICATIONS]
		$title = 'Feedback received';   // [NOTIFICATIONS]
		$message = 'A resident sent feedback on complaint ' . ($c['reference_no'] ?: '#' . $complaintId) . '.';   // [NOTIFICATIONS]
		if ($c['assigned_to'] !== null && $c['officer_role'] !== null) {   // [NOTIFICATIONS]
			notify_user($pdo, (int) $c['assigned_to'], 'feedback_received', $title, $message, $pages[$c['officer_role']] ?? null);   // [NOTIFICATIONS]
		} else {   // [NOTIFICATIONS]
			$role = notif_complaint_links($c['department'])['role'];   // [NOTIFICATIONS]
			if ($role !== null) {   // [NOTIFICATIONS]
				notify_role($pdo, $role, 'feedback_received', $title, $message, $pages[$role]);   // [NOTIFICATIONS]
			}   // [NOTIFICATIONS]
		}   // [NOTIFICATIONS]
	}   // [NOTIFICATIONS]

	// true when the resident's feedback on this complaint says "not resolved"
	function notif_said_not_resolved(PDO $pdo, int $complaintId): bool
	{
		$prep = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE complaint_id = ? AND resolution_status = 'no'");
		$prep->execute([$complaintId]);
		return (int) $prep->fetchColumn() > 0;
	}

	// true when the officer assigned the complaint to themselves (from complaint_activity_log), so they aren't told about it
	function notif_self_assigned(PDO $pdo, int $complaintId): bool
	{
		try {
			$prep = $pdo->prepare("SELECT new_value, actor_name FROM complaint_activity_log WHERE complaint_id = ? AND activity_type = 'assignment' ORDER BY ID DESC LIMIT 1");
			$prep->execute([$complaintId]);
			$log = $prep->fetch();
			return $log && trim((string) $log['new_value']) !== '' && trim((string) $log['new_value']) === trim((string) $log['actor_name']);
		} catch (Exception $ex) {
			return false;
		}
	}

	// One complaint changed: one message to the resident (status, remarks and new photos
	// together), and one to a newly assigned officer.
	function notif_watch_changed(PDO $pdo, array $c, array $w, string $hash, int $photos, ?int $assigned, bool $reopened): void
	{
		$ref = $c['reference_no'] ?: ('#' . $c['ID']);
		$parts = [];
		// when the resident reopened it themselves, they don't need to hear about the status change
		if ($w['status'] !== $c['status'] && !$reopened) {
			$parts[] = 'Status changed from ' . $w['status'] . ' to ' . $c['status'] . '.';
		}
		if ($w['remarks_hash'] !== $hash && trim((string) $c['officer_remarks']) !== '') {
			$parts[] = 'Remarks: ' . $c['officer_remarks'];
		}
		$newPhotos = $photos - (int) $w['photos'];
		if ($newPhotos > 0) {
			$parts[] = $newPhotos . ' new photo' . ($newPhotos > 1 ? 's were' : ' was') . ' added showing progress.';
		}
		if (count($parts) > 0 && $c['acc_id']) {
			$title = ($w['status'] !== $c['status'] && !$reopened) ? 'Complaint ' . $ref . ': ' . $c['status'] : 'Update on complaint ' . $ref;
			notify_user($pdo, (int) $c['acc_id'], 'complaint_update', $title, implode("\n", $parts), 'user/index.php');
		}

		$oldAssigned = $w['assigned_to'] !== null ? (int) $w['assigned_to'] : null;
		if ($assigned !== null && $assigned !== $oldAssigned && !notif_self_assigned($pdo, (int) $c['ID'])) {
			$links = notif_complaint_links((string) $c['department']);
			notify_user($pdo, $assigned, 'complaint_assigned', 'Complaint ' . $ref . ' assigned to you',
				'You were assigned a ' . $c['category'] . ' complaint (' . $c['department'] . ').', $links['officer_link']);
		}
	}

	// ---------- The officers' bell, added to their pages automatically ----------

	// Every officer page loads this file through its sidebar.php, so the bell (and the live
	// dashboard refresh that comes with it) is put into the page here: right after the page's
	// <main class="main"> tag, the same spot a sidebar line would put it.
	// Pages that already have a bell (user/side_start.php) are left as they are.
	function notif_auto_bell(PDO $pdo): void
	{
		if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['ID'])) {
			return;
		}
		if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'notifications.php') {
			return;
		}
		$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
		$prep->execute([(int) $_SESSION['ID']]);
		if (!in_array($prep->fetchColumn(), NOTIF_AUTO_BELL_ROLES, true)) {
			return;
		}
		// path from the page to the site root ('' for root pages, '../' for the role folders)
		$pageDir = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '';
		$root = ($pageDir === realpath(__DIR__)) ? '' : '../';
		$bell = '<div class="notif-corner">' . notif_bell($root) . '</div>';

		ob_start(function ($html) use ($bell) {
			if (strpos($html, 'id="notif-root"') !== false) {
				return $html;   // the page already has a bell
			}
			return preg_replace('/<(main|div)\b[^>]*\bclass="main"[^>]*>/i', '$0' . $bell, $html, 1);
		});
	}
	notif_auto_bell($pdo);

	// [NOTIFICATIONS] end of new file
?>