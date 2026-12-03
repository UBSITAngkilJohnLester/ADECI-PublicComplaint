<?php
require_once "../dbconn.php";
$current = basename($_SERVER['PHP_SELF']);

// sub-pages that should keep their parent menu item highlighted
$parents = [
	'manage_edit_complaints.php' => 'complaints.php',
	'edit_acc.php' => 'acc.php'
];
$current = $parents[$current] ?? $current;

$menu = [
	'index.php' => 'Dashboard',
	'complaints.php' => 'Complaints',
	'feedback.php' => 'Feedback',
	'acc.php' => 'Account'
];

// icon for each menu item (inline SVG, so CSS can change its color)
$icons = [
	// pushpin
	'index.php' => '<path d="M9 3h6M10 3v6l-3 4h10l-3-4V3M12 13v8"/>',
	// document with pencil
	'complaints.php' => '<path d="M14 11V7l-4-4H4v18h9M10 3v4h4M7 11h4M7 15h3M20.5 12.5l-5 5-.5 3 3-.5 5-5z"/>',
	// exclamation in a circle
	'feedback.php' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
	// person
	'acc.php' => '<circle cx="12" cy="7" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8z"/>'
];

// number of complaints still waiting, shown next to "Complaints"
$waiting = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
?>
<style>
	.side a.side-link:not(.side-logout) { display: flex; align-items: center; justify-content: flex-start; gap: .7rem; padding-left: .8rem; padding-right: .6rem; }
	.side-icon { width: 1.4em; height: 1.4em; flex: 0 0 auto; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; transition: stroke .15s; }
	.side a.side-link:not(.side-logout):hover,
	.side a.side-link:not(.side-logout):focus-visible { background: #fff !important; color: #0b2a5b !important; }
	.side a.side-link:hover .side-icon,
	.side a.side-link:focus-visible .side-icon,
	.side a.side-link.active .side-icon { stroke: #0b2a5b; }
	.side a.side-link .side-badge { margin-left: auto; }
</style>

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
				<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><?php echo $icons[$file]; ?></svg>
				<span><?php echo $label; ?></span>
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