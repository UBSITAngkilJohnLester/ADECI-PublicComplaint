<?php
// Shared resident sidebar. Set $active before including:
// 'complaints', 'announcements' or 'account'
$active = $active ?? '';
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
</style>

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

		<a href="index.php" class="side-link <?php echo $active == 'complaints' ? 'active' : ''; ?>">
			<!-- document with pencil -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 11V7l-4-4H4v18h9M10 3v4h4M7 11h4M7 15h3M20.5 12.5l-5 5-.5 3 3-.5 5-5z"/></svg>
			<span>My Complaints</span>
		</a>
		<a href="announcements.php" class="side-link <?php echo $active == 'announcements' ? 'active' : ''; ?>">
			<!-- megaphone -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10v4h4l9 5V5l-9 5zM7 14l1.5 6h3L10 15.5M19 9l3-2M19.5 12H23M19 15l3 2"/></svg>
			<span>Announcements</span>
		</a>
		<a href="acc.php" class="side-link <?php echo $active == 'account' ? 'active' : ''; ?>">
			<!-- person -->
			<svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8z"/></svg>
			<span>Account</span>
		</a>

		<a href="logout.php" class="side-link side-logout">Logout</a>
	</div>

	<!-- PAGE CONTENT STARTS HERE -->
	<div class="main">