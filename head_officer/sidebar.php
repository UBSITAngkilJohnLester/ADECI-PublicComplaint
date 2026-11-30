

 <body>  <?php require_once "sidebar.php"; ?>  <?php require_once "sidebar_end.php"; ?>


<?php
require_once "../dbconn.php";
$current = basename($_SERVER['PHP_SELF']);

// sub-pages that should keep their parent menu item highlighted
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

// number of complaints still waiting, shown next to "Complaints"
$waiting = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
?>
<div class="topbar">
	<button type="button" class="menu-btn" id="menuBtn" aria-label="Open menu">&#9776; Menu</button>
	<div class="brand">Barangay Camp 7</div>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="layout">
	<aside class="side" id="side">
		<button type="button" class="side-close" id="sideClose">Close</button>

		<div class="side-brand">Barangay Camp 7<small>Service Monitoring System</small></div>

		<?php foreach ($menu as $file => $label): ?>
			<a href="<?php echo $file; ?>" class="side-link<?php echo $current == $file ? ' active' : ''; ?>"<?php echo $current == $file ? ' aria-current="page"' : ''; ?>>
				<?php echo $label; ?>
				<?php if ($file == 'manage_complaints.php' && $waiting > 0): ?>
					<span class="side-badge" title="<?php echo $waiting; ?> waiting for action"><?php echo $waiting; ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>

		<a href="logout.php" class="side-link side-logout">Logout</a>
	</aside>

	<script>
		// open / close the menu on phones and tablets
		(function () {
			var side = document.getElementById('side');
			var backdrop = document.getElementById('backdrop');
			function setOpen(open) {
				side.classList.toggle('open', open);
				backdrop.classList.toggle('show', open);
			}
			document.addEventListener('click', function (e) {
				if (e.target.closest('#menuBtn')) { setOpen(true); }
				else if (e.target.closest('#sideClose') || e.target.closest('#backdrop')) { setOpen(false); }
			});
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setOpen(false); } });
		})();
	</script>

	<main class="main">
	<div class="page-wrap<?php echo (isset($pageWidth) && $pageWidth == 'wide') ? ' wide' : ''; ?>">