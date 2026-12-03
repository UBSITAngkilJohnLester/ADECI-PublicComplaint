<?php
// Sidebar for the Secretary pages.
// Include it right after the body tag with: require_once "sidebar.php";
// Optional: set $pageWidth = 'wide'; before including it for pages with wide content.
// Close it at the bottom of the page with: require_once "sidebar_end.php";

$current = basename($_SERVER['SCRIPT_NAME']);
require_once "../dbconn.php";

// number of complaints waiting (Pending) for this department, shown next to "Complaints"
$waiting = 0;
if (isset($pdo)) {
	$waitPrep = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE department = 'Katarungang Pambarangay' AND status = 'Pending'");
	$waitPrep->execute();
	$waiting = (int)$waitPrep->fetchColumn();
}

// which menu item is highlighted on which page
$menu = [
	['label' => 'Dashboard',  'href' => 'index.php',      'pages' => ['index.php']],
	['label' => 'Complaints', 'href' => 'manage_complaints.php', 'pages' => ['manage_complaints.php', 'manage_edit_complaints.php'], 'badge' => $waiting],
	['label' => 'Feedback',   'href' => 'feedback.php',   'pages' => ['feedback.php']],
	['label' => 'Account',    'href' => 'acc.php',        'pages' => ['acc.php', 'edit_acc.php']]
];

// icon for each menu item (inline SVG, so CSS can change its color)
$icons = [
	// pushpin
	'Dashboard'  => '<path d="M9 3h6M10 3v6l-3 4h10l-3-4V3M12 13v8"/>',
	// document with pencil
	'Complaints' => '<path d="M14 11V7l-4-4H4v18h9M10 3v4h4M7 11h4M7 15h3M20.5 12.5l-5 5-.5 3 3-.5 5-5z"/>',
	// exclamation in a circle
	'Feedback'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
	// person
	'Account'    => '<circle cx="12" cy="7" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8z"/>'
];

$pageWidth = $pageWidth ?? '';
?>
<style>
	.side a.side-link:not(.side-logout) { display: flex; align-items: center; justify-content: flex-start; gap: .7rem; padding-left: .8rem; padding-right: .6rem; }
	.side-icon { width: 1.4em; height: 1.4em; flex: 0 0 auto; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; transition: stroke .15s; }
	.side a.side-link:not(.side-logout):hover,
	.side a.side-link:not(.side-logout):focus-visible { background: #fff !important; color: #0b2a5b !important; }
	/* blue icon on hover, and on the current page (its button is white) */
	.side a.side-link:hover .side-icon,
	.side a.side-link:focus-visible .side-icon,
	.side a.side-link.active .side-icon { stroke: #0b2a5b; }
	.side a.side-link .side-badge { margin-left: auto; }
</style>

<div class="topbar">
	<button type="button" class="menu-btn" id="menuBtn">Menu</button>
	<div class="brand">Barangay Camp 7</div>
</div>

<div class="layout">
	<aside class="side" id="side">
		<button type="button" class="side-close" id="sideClose">Close</button>

		<div class="side-brand">
			Barangay Camp 7
			<small>Service Monitoring System</small>
			<small>Katarungang Pambarangay Office</small>
		</div>

		<?php foreach ($menu as $m): ?>
			<a class="side-link <?php echo in_array($current, $m['pages']) ? 'active' : ''; ?>" href="<?php echo $m['href']; ?>">
				<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><?php echo $icons[$m['label']]; ?></svg>
				<span><?php echo $m['label']; ?></span>
				<?php if (!empty($m['badge'])): ?><span class="side-badge"><?php echo $m['badge']; ?></span><?php endif; ?>
			</a>
		<?php endforeach; ?>

		<a class="side-link side-logout" href="logout.php">Logout</a>
	</aside>
	<div class="backdrop" id="backdrop"></div>

	<div class="main">
		<div class="page-wrap <?php echo $pageWidth === 'wide' ? 'wide' : ''; ?>">