<?php
require_once __DIR__ . "/../notifications_lib.php"; // [NOTIFICATIONS] added: loads the bell notification functions (notifications_lib.php)
$current = basename($_SERVER['PHP_SELF']);

$menu = [
    'index.php' => 'Dashboard',
    'activity_logs.php' => 'Activity Logs',
    'manage_accounts.php' => 'Manage Accounts',
    'pending_accounts.php' => 'Approvals',
    'retention.php' => 'Complaint Deletion',
    'recycle_bin.php' => 'Recycle Bin',
    'logout.php' => 'Logout'
];

$icons = [
    'index.php' => '<path d="M3 10.5L12 3l9 7.5M5 9v12h14V9M9 21v-7h6v7"/>',
    'activity_logs.php' => '<path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'manage_accounts.php' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-5 3-8 7-8 2 0 4 1 5 2M17 11l2 2 4-4"/>',
    'pending_accounts.php' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'retention.php' => '<path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/>',
    'recycle_bin.php' => '<i class="bi bi-recycle"></i>',
    'logout.php' => '<path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>'
];

$pendingBadge = (int) ($pendingCount ?? 0);
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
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

                <?php if ($file === 'recycle_bin.php'): ?>

                    <i class="bi bi-recycle side-icon recycle-icon"
                        aria-hidden="true"></i>

                <?php else: ?>

                    <svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <?php echo $icons[$file]; ?>
                    </svg>

                <?php endif; ?>
                <span class="side-text">
                    <?php echo htmlspecialchars($label); ?>
                </span>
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
