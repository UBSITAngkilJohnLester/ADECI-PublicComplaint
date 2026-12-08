<?php
session_start();
require_once "../dbconn.php";

if (!isset($_SESSION['ID'])) {
    session_destroy();
    header("location:../index.php");
    exit();
}

// Check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
    session_destroy();
    header("location:../index.php");
    exit();
}

// Which section is open
$section = $_GET['section'] ?? 'filed';

if (!in_array($section, ['filed', 'assigned', 'changes'])) {
    $section = 'filed';
}

$roleNames = [
    'admin'               => 'Administrator',
    'user'                => 'Resident',
    'resident'            => 'Resident',
    'barangay_captain'    => 'Captain',
    'secretary'           => 'Secretary',
    'environment_officer' => 'Environment Officer',
    'health_officer'      => 'Health Officer',
];

$rows = [];

if ($section == 'filed') {

    // Section 1: Complaints filed and deleted
    $prep = $pdo->prepare("
        SELECT
            happened_at,
            event,
            reference_no,
            category,
            who,
            reason,
            who_role
        FROM (

            SELECT
                c.date_submitted AS happened_at,
                'Filed' AS event,
                c.reference_no,
                c.category,
                CONCAT(a.firstname, ' ', a.lastname) AS who,
                NULL AS reason,
                a.status AS who_role
            FROM complaints c
            JOIN accounts a ON c.acc_id = a.ID

            UNION ALL

            SELECT
                d.deleted_at,
                'Deleted',
                d.reference_no,
                d.category,
                CONCAT(u.firstname, ' ', u.lastname),
                d.reason,
                u.status
            FROM deletion_log d
            LEFT JOIN accounts u ON d.deleted_by = u.ID

            UNION ALL

            SELECT
                p.deleted_at,
                'Permanently deleted',
                p.reference_no,
                p.category,
                CONCAT(u.firstname, ' ', u.lastname),
                p.reason,
                u.status
            FROM permanent_deletion_log p
            LEFT JOIN accounts u ON p.deleted_by = u.ID

        ) AS events

        ORDER BY happened_at DESC
        LIMIT 30
    ");

    $prep->execute();
    $rows = $prep->fetchAll();

} elseif ($section == 'assigned') {

    // Section 2: Assignment history
    $prep = $pdo->prepare("
        SELECT
            ID,
            happened_at,
            action AS event,
            reference_no,
            category,
            actor_name AS who,
            actor_role AS who_role,
            old_value,
            new_value
        FROM complaint_activity_log
        WHERE activity_type = 'assignment'
        ORDER BY happened_at DESC, ID DESC
        LIMIT 30
    ");

    $prep->execute();
    $rows = $prep->fetchAll();

} else {

    // Section 3: Complaint status changes and uploaded photos/videos
    // Keep all historical records and their original timestamps.
    $prep = $pdo->prepare("
        SELECT
            ID,
            happened_at,
            reference_no,
            category,
            status,
            who,
            who_role
        FROM (

            -- Permanent status change history
            SELECT
                ID,
                happened_at,
                reference_no,
                category,
                new_value AS status,
                actor_name AS who,
                actor_role AS who_role
            FROM complaint_activity_log
            WHERE activity_type = 'change'

            UNION ALL

            -- Uploaded photos and videos
            SELECT
                p.ID,
                p.date_added AS happened_at,
                c.reference_no,
                c.category,
                NULL AS status,
                CONCAT(u.firstname, ' ', u.lastname) AS who,
                u.status AS who_role
            FROM complaint_update_photos p
            JOIN complaints c ON p.complaint_id = c.ID
            JOIN accounts u ON p.acc_id = u.ID

        ) AS events

        ORDER BY happened_at DESC, ID DESC
    ");

    $prep->execute();
    $rows = $prep->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activity Logs</title>

    <!-- [NOTIFICATIONS] changed: the integrity hash on main was missing one letter ("...wvR9gX..."), which makes the browser block Bootstrap. This is the correct hash. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
        crossorigin="anonymous">

    <link rel="stylesheet" href="../assets/css/barangay.css">
    <!-- [NOTIFICATIONS] added: same sidebar layout as admin/index.php -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/user.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <?php // [NOTIFICATIONS] added: use the same sidebar + top bar (with the bell) as admin/index.php.
    // The old navbar below is kept but switched off with if (false), so nothing of yours is deleted.
    $pageWidth = 'wide';
    if (!isset($pendingCount)) { $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM accounts WHERE status = 'user' AND verification_status = 'pending'")->fetchColumn(); }
    require_once "admin_sidebar.php";
    if (false) { ?>
    <nav class="navbar navbar-expand-md">
        <div class="container-fluid">

            <span class="navbar-brand">Barangay Camp 7</span>

            <button class="navbar-toggler" type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#sideMenu"
                aria-controls="sideMenu"
                aria-label="Open menu">

                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="offcanvas offcanvas-start" tabindex="-1"
                id="sideMenu"
                aria-labelledby="sideMenuLabel">

                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="sideMenuLabel">Menu</h5>

                    <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="offcanvas"
                        aria-label="Close"></button>
                </div>

                <div class="offcanvas-body">
                    <ul class="navbar-nav flex-grow-1 align-items-md-center gap-md-3">

                        <li class="nav-item">
                            <a class="nav-link" href="index.php">Dashboard</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link active" href="activity_logs.php">Activity Logs</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="manage_accounts.php">Manage Accounts</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="pending_accounts.php">Approvals</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="retention.php">Complaint Deletion</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="recycle_bin.php">Recycle Bin</a>
                        </li>

                        <li class="nav-item ms-md-auto">
                            <a class="nav-link ms-auto" href="logout.php">Logout</a>
                        </li>

                    </ul>
                </div>
            </div>
        </div>
    </nav>
    <?php } // [NOTIFICATIONS] added: end of the switched-off navbar ?>

    <div class="container-fluid p-4">

        <h1>Activity Logs</h1>

        <div class="d-flex flex-wrap gap-2 mb-3">

            <a href="activity_logs.php?section=filed"
                class="btn <?php echo $section == 'filed' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Complaints Filed
            </a>

            <a href="activity_logs.php?section=assigned"
                class="btn <?php echo $section == 'assigned' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Assignments
            </a>

            <a href="activity_logs.php?section=changes"
                class="btn <?php echo $section == 'changes' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Complaint Changes
            </a>

        </div>

        <?php if ($section == 'filed') { ?>

            <p class="mb-3">
                Complaints filed by residents, and complaints that were deleted.
                Newest first, latest 30.
            </p>

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Date and Time</th>
                            <th>What Happened</th>
                            <th>Reference No.</th>
                            <th>Category</th>
                            <th>By</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$rows) { ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No complaints yet.
                                </td>
                            </tr>
                        <?php } ?>

                        <?php foreach ($rows as $r) { ?>

                            <tr>

                                <td>
                                    <?php echo date("M d, Y h:i A", strtotime($r['happened_at'])); ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo $r['event'] == 'Filed' ? 'bg-primary' : 'bg-danger'; ?>">
                                        <?php echo htmlspecialchars($r['event']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['reference_no']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['category']); ?>
                                </td>

                                <td>

                                    <?php if ($r['who'] === null) { ?>

                                        <span class="text-muted">Unknown</span>

                                    <?php } else { ?>

                                        <?php echo htmlspecialchars($r['who']); ?>

                                    <?php } ?>

                                    <?php if ($r['event'] == 'Deleted') { ?>

                                        <small class="text-muted">
                                            (<?php
                                                if ($r['reason'] == 'retention') {
                                                    echo '3-month cleanup';
                                                } else {
                                                    echo htmlspecialchars(
                                                        $roleNames[$r['who_role']] ?? 'Unknown'
                                                    );
                                                }
                                            ?>)
                                        </small>

                                    <?php } elseif ($r['event'] == 'Permanently deleted') { ?>

                                        <small class="text-muted">
                                            (<?php echo htmlspecialchars(
                                                $roleNames[$r['who_role']] ?? 'Unknown'
                                            ); ?>)
                                        </small>

                                    <?php } ?>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        <?php } elseif ($section == 'assigned') { ?>

            <p class="mb-3">
                History of complaint assignments.
                Newest first, latest 30.
            </p>

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Date and Time</th>
                            <th>Action</th>
                            <th>Reference No.</th>
                            <th>Category</th>
                            <th>Previous Officer</th>
                            <th>New Officer</th>
                            <th>Changed By</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$rows) { ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No assignment history yet.
                                </td>
                            </tr>
                        <?php } ?>

                        <?php foreach ($rows as $r) { ?>

                            <tr>

                                <td>
                                    <?php echo date("M d, Y h:i A", strtotime($r['happened_at'])); ?>
                                </td>

                                <td class="fw-semibold">
                                    <?php echo htmlspecialchars($r['event']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['reference_no']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['category']); ?>
                                </td>

                                <td>
                                    <?php if ($r['old_value'] === null || $r['old_value'] === '') { ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php } else { ?>
                                        <?php echo htmlspecialchars($r['old_value']); ?>
                                    <?php } ?>
                                </td>

                                <td>
                                    <?php if ($r['new_value'] === null || $r['new_value'] === '') { ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php } else { ?>
                                        <?php echo htmlspecialchars($r['new_value']); ?>
                                    <?php } ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['who'] ?? 'Unknown'); ?>

                                    <small class="text-muted">
                                        (<?php echo htmlspecialchars(
                                            $roleNames[$r['who_role']] ?? $r['who_role'] ?? 'Unknown'
                                        ); ?>)
                                    </small>
                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        <?php } else { ?>

            <p class="mb-3">
                History of complaint status updates and uploaded photos or videos.
                Newest first. All historical records are retained.
            </p>

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Date and Time</th>
                            <th>Status</th>
                            <th>Reference No.</th>
                            <th>Category</th>
                            <th>By</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$rows) { ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No changes yet.
                                </td>
                            </tr>
                        <?php } ?>

                        <?php foreach ($rows as $r) { ?>

                            <tr>

                                <td>
                                    <?php echo date("M d, Y h:i A", strtotime($r['happened_at'])); ?>
                                </td>

                                <td>
                                    <?php if (!empty($r['status'])) { ?>

                                        <span class="badge <?php
                                            echo [
                                                'Pending' => 'bg-warning text-dark',
                                                'Under Investigation' => 'bg-info text-dark',
                                                'Action Taken' => 'bg-primary',
                                                'Resolved' => 'bg-success',
                                                'Rejected' => 'bg-danger'
                                            ][$r['status']] ?? 'bg-secondary';
                                        ?>">
                                            <?php echo htmlspecialchars($r['status']); ?>
                                        </span>

                                    <?php } else { ?>

                                        <span class="badge bg-secondary">
                                            Photo/Video Uploaded
                                        </span>

                                    <?php } ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['reference_no']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['category']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['who'] ?? 'Unknown'); ?>

                                    <?php if (!empty($r['who_role'])) { ?>
                                        <small class="text-muted">
                                            (<?php echo htmlspecialchars(
                                                $roleNames[$r['who_role']] ?? $r['who_role']
                                            ); ?>)
                                        </small>
                                    <?php } ?>
                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        <?php } ?>

    </div>

    <?php require_once "admin_sidebar_end.php"; // [NOTIFICATIONS] added: closes the sidebar layout ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>

</body>
</html>
