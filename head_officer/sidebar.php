<?php
require_once "../dbconn.php";

$current = basename($_SERVER['PHP_SELF']);

// Keep the parent menu highlighted on subpages
$parents = [
	'manage_edit_complaints.php' => 'manage_complaints.php',
	'edit_acc.php' => 'acc.php'
];

$current = $parents[$current] ?? $current;

$menu = [
	'index.php' => 'Dashboard',
	'manage_complaints.php' => 'Complaints',
	'monitoring.php' => 'Monitoring',
	'admin_feedback.php' => 'Feedback',
	'reports.php' => 'Reports',
	'admin_announcement.php' => 'Announcements',
	'acc.php' => 'Account'
];

$icons = [
	'index.php' => '<path d="M3 10.5L12 3l9 7.5M5 9v12h14V9M9 21v-7h6v7"/>',
	'manage_complaints.php' => '<path d="M14 11V7l-4-4H4v18h9M10 3v4h4M7 11h4M7 15h3M20.5 12.5l-5 5-.5 3 3-.5 5-5z"/>',
	'monitoring.php' => '<circle cx="10" cy="10" r="7"/><path d="M15 15l6 6M6.5 9a4 4 0 0 1 3-2.8"/>',
	'admin_feedback.php' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
	'reports.php' => '<path d="M8 2h9l4 4v12H8zM17 2v4h4M4 6v16h12M11 14l2.5-3 2 2 3-3.5M16 9.5h2.5V12"/>',
	'admin_announcement.php' => '<path d="M3 10v4h4l9 5V5l-9 5zM7 14l1.5 6h3L10 15.5M19 9l3-2M19.5 12H23M19 15l3 2"/>',
	'acc.php' => '<circle cx="12" cy="7" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8z"/>'
];

$waiting = (int) $pdo->query(
	"SELECT COUNT(*) FROM complaints WHERE status = 'Pending'"
)->fetchColumn();
?>

<link rel="stylesheet" href="../assets/css/user.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/user.css'); ?>">

<!-- Mobile topbar -->
<div class="topbar">
	<button type="button" class="menu-btn" id="openMenu">
		<svg viewBox="0 0 24 24" aria-hidden="true">
			<path d="M3 6h18M3 12h18M3 18h18" />
		</svg>
	</button>
	<div class="brand">Barangay Camp 7</div>
</div>

<div class="backdrop rail-backdrop" id="backdrop"></div>

<div class="layout rail">

	<aside class="side" id="sidebar">

		<button type="button" class="side-toggle"
			id="railToggle"
			aria-label="Menu"
			aria-expanded="false"
			title="Menu">

			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true">
				<path d="M4 6h16M4 12h16M4 18h16" />
			</svg>
			<span class="side-text">Menu</span>
		</button>

		<?php foreach ($menu as $file => $label): ?>

			<a href="<?php echo $file; ?>"
				class="side-link <?php echo $current == $file ? 'active' : ''; ?>"
				title="<?php echo htmlspecialchars($label); ?>"
				aria-label="<?php echo htmlspecialchars($label); ?>"
				<?php echo $current == $file ? 'aria-current="page"' : ''; ?>>

				<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true">
					<?php echo $icons[$file]; ?>
				</svg>

				<span class="side-text"><?php echo $label; ?></span>

				<?php if ($file == 'manage_complaints.php' && $waiting > 0): ?>
					<span class="side-badge"
						title="<?php echo $waiting; ?> waiting for action">
						<?php echo $waiting; ?>
					</span>
				<?php endif; ?>

			</a>

		<?php endforeach; ?>
	</aside>
	<script>
		const side = document.getElementById('sidebar');
		const backdrop = document.getElementById('backdrop');
		const railToggle = document.getElementById('railToggle');
		const openButton = document.getElementById('openMenu');

		function openMenu() {
			side.classList.add('open');
			backdrop.classList.add('show');
			railToggle.setAttribute('aria-expanded', 'true');
		}

		function closeMenu() {
			side.classList.remove('open');
			backdrop.classList.remove('show');
			railToggle.setAttribute('aria-expanded', 'false');
		}

		openButton.addEventListener('click', openMenu);

		railToggle.addEventListener('click', function() {
			if (side.classList.contains('open')) {
				closeMenu();
			} else {
				openMenu();
			}
		});

		backdrop.addEventListener('click', closeMenu);

		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape') closeMenu();
		});
	</script>
	<main class="main">
		<div class="page-wrap<?php echo (isset($pageWidth) && $pageWidth == 'wide') ? ' wide' : ''; ?>">
	<?php // [NOTIFICATIONS] added: the notification bell (top right corner) ?>
	<div class="notif-corner"><?php if (function_exists('notif_bell')) echo notif_bell(); ?></div>