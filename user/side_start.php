<?php
require_once __DIR__ . "/../notifications_lib.php"; // [NOTIFICATIONS] added: loads the bell notification functions (notifications_lib.php)
// Shared resident sidebar. Set $active before including:
// 'complaints', 'announcements' or 'account'
$active = $active ?? '';
?>

<link rel="stylesheet" href="../assets/css/user.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/user.css'); ?>">

<!-- PHONE: top bar with a Menu button -->
<div class="topbar">
    <button type="button" class="menu-btn" id="openMenu">
		<svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 6h18M3 12h18M3 18h18"/>
    </svg>
	</button>
    <div class="brand">Barangay Camp 7</div>
</div>
<div class="backdrop rail-backdrop" id="backdrop"></div>

<div class="layout rail">
	<!-- SIDEBAR: icons only. The menu button at the top shows the names. -->
	<div class="side" id="sidebar">
		<button type="button" class="side-toggle" id="railToggle" aria-label="Menu" aria-expanded="false" title="Menu">
			<!-- hamburger -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
			<span class="side-text">Menu</span>
		</button>

		<a href="choose_category.php" class="side-cta" title="File a Complaint" aria-label="File a Complaint">
			<!-- plus -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
			<span class="side-text">File a Complaint</span>
		</a>

		<a href="index.php" class="side-link <?php echo $active == 'complaints' ? 'active' : ''; ?>" title="My Complaints" aria-label="My Complaints"<?php echo $active == 'complaints' ? ' aria-current="page"' : ''; ?>>
			<!-- document with pencil -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 11V7l-4-4H4v18h9M10 3v4h4M7 11h4M7 15h3M20.5 12.5l-5 5-.5 3 3-.5 5-5z"/></svg>
			<span class="side-text">My Complaints</span>
		</a>
		<a href="announcements.php" class="side-link <?php echo $active == 'announcements' ? 'active' : ''; ?>" title="Announcements" aria-label="Announcements"<?php echo $active == 'announcements' ? ' aria-current="page"' : ''; ?>>
			<!-- megaphone -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10v4h4l9 5V5l-9 5zM7 14l1.5 6h3L10 15.5M19 9l3-2M19.5 12H23M19 15l3 2"/></svg>
			<span class="side-text">Announcements</span>
		</a>
		<a href="acc.php" class="side-link <?php echo $active == 'account' ? 'active' : ''; ?>" title="Account" aria-label="Account"<?php echo $active == 'account' ? ' aria-current="page"' : ''; ?>>
			<!-- person -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8z"/></svg>
			<span class="side-text">Account</span>
		</a>
	</div>

	<!-- PAGE CONTENT STARTS HERE -->
	<div class="main">
	<div class="notif-corner"><?php echo notif_bell(); ?></div><?php // [NOTIFICATIONS] added: the bell in the top-right corner ?>
