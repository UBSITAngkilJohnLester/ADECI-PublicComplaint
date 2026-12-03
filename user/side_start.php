<?php
// Shared resident sidebar. Set $active before including:
// 'complaints', 'announcements' or 'account'
$active = $active ?? '';
?>
<!-- PHONE: top bar with a Menu button -->
<div class="topbar">
	<button type="button" class="menu-btn" id="openMenu">&#9776; Menu</button>
	<div class="brand">Barangay Camp 7</div>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="layout">

	<!-- SIDEBAR -->
	<div class="side" id="sidebar">
		<button type="button" class="side-close" id="closeMenu">&times; Close</button>
		<div class="side-brand">Barangay Camp 7<small class="text-white">Service Monitoring System</small></div>

		<a href="choose_category.php" class="side-cta">+ File a Complaint</a>

		<a href="index.php" class="side-link <?php echo $active == 'complaints' ? 'active' : ''; ?>">My Complaints</a>
		<a href="announcements.php" class="side-link <?php echo $active == 'announcements' ? 'active' : ''; ?>">View Announcements</a>
		<a href="acc.php" class="side-link <?php echo $active == 'account' ? 'active' : ''; ?>">Account</a>

		<a href="logout.php" class="side-link side-logout">Logout</a>
	</div>

	<!-- PAGE CONTENT STARTS HERE -->
	<div class="main">