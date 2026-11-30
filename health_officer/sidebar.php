<?php
// Sidebar for the Health and Sanitation Officer pages.
// Include it right after the body tag with: require_once "sidebar.php";
// Optional: set $pageWidth = 'wide'; before including it for pages with wide content.
// Close it at the bottom of the page with: require_once "sidebar_end.php";

$current = basename($_SERVER['SCRIPT_NAME']);
require_once "../dbconn.php";

// number of complaints waiting (Pending) for this department, shown next to "Complaints"
$waiting = 0;
if (isset($pdo)) {
	$waitPrep = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE department = 'Health and Sanitation' AND status = 'Pending'");
	$waitPrep->execute();
	$waiting = (int)$waitPrep->fetchColumn();
}

// which menu item is highlighted on which page
$menu = [
	['label' => 'Dashboard',  'href' => 'index.php',      'pages' => ['index.php']],
	['label' => 'Complaints', 'href' => 'complaints.php', 'pages' => ['complaints.php', 'manage_edit_complaints.php'], 'badge' => $waiting],
	['label' => 'Feedback',   'href' => 'feedback.php',   'pages' => ['feedback.php']],
	['label' => 'Account',    'href' => 'acc.php',        'pages' => ['acc.php', 'edit_acc.php']]
];

$pageWidth = $pageWidth ?? '';
?>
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
			<small>Health and Sanitation Office</small>
		</div>

		<?php foreach ($menu as $m): ?>
			<a class="side-link <?php echo in_array($current, $m['pages']) ? 'active' : ''; ?>" href="<?php echo $m['href']; ?>"><?php echo $m['label']; ?><?php if (!empty($m['badge'])): ?><span class="side-badge"><?php echo $m['badge']; ?></span><?php endif; ?></a>
		<?php endforeach; ?>

		<a class="side-link side-logout" href="logout.php">Logout</a>
	</aside>
	<div class="backdrop" id="backdrop"></div>

	<div class="main">
		<div class="page-wrap <?php echo $pageWidth === 'wide' ? 'wide' : ''; ?>">