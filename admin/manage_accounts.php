<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
    session_destroy();
    header("location:../index.php");
    exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
    session_destroy();
    header("location:../index.php");
    exit();
}

function generateTempPassword(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($chars) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_id'])) {
    csrf_check();

    $targetId = (int) $_POST['reset_id'];

    $prep = $pdo->prepare("SELECT username, status FROM accounts WHERE ID = ?");
    $prep->execute([$targetId]);
    $target = $prep->fetch();

    if (!$target) {
        $error = "Account not found.";
    } elseif ($target['status'] === 'admin') {
        // enforced server-side, not just by the disabled button
        $error = "Admin passwords cannot be reset here.";
    } else {
        $temp = generateTempPassword();
        $hash = password_hash($temp, PASSWORD_DEFAULT);

        // reset_requested = NULL clears the "Reset requested" badge
       $prep = $pdo->prepare("UPDATE accounts SET password = ?, must_change_password = 1, reset_requested = NULL, failed_attempts = 0, locked_until = NULL WHERE ID = ?");
        $prep->execute([$hash, $targetId]);

        $message = "Password for <strong>" . htmlspecialchars($target['username']) .
            "</strong> was reset. Temporary password: <code class='fs-5'>" . htmlspecialchars($temp) .
            "</code><br>Copy it now. It won't be shown again.";
    }
}

// badge colour per role
$badges = [
    'admin'               => 'bg-danger',
    'barangay_captain'    => 'bg-primary',
    'secretary'           => 'bg-secondary',
    'environment_officer' => 'bg-success',
    'health_officer'      => 'bg-info',
    'user'                => 'bg-dark',
];

// accounts that asked for a password reset come first
$prep = $pdo->prepare("SELECT * FROM accounts ORDER BY reset_requested IS NULL, reset_requested, status");
$prep->execute();
$rows = $prep->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Accounts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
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

            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu" aria-label="Open menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="offcanvas offcanvas-start" tabindex="-1" id="sideMenu" aria-labelledby="sideMenuLabel">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="sideMenuLabel">Menu</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav flex-grow-1 align-items-md-center gap-md-3">
                        <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="activity_logs.php">Activity Logs</a></li>
                        <li class="nav-item"><a class="nav-link active" href="manage_accounts.php">Manage Accounts</a></li>
                        <li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
                        <li class="nav-item"><a class="nav-link" href="retention.php">Complaint Deletion</a></li>
                        <li class="nav-item"><a class="nav-link" href="recycle_bin.php">Recycle Bin</a></li>
                        <li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    <?php } // [NOTIFICATIONS] added: end of the switched-off navbar ?>

    <div class="container-fluid p-4">
        <h1>Manage Accounts</h1>

        <?php if ($message) { ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>
        <?php if ($error) { ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="mb-0 mt-0">Accounts</h2>
            <a href="add_acc.php" class="btn btn-primary">+ New Account</a>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-stack">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Address</th>
                        <th>Contact Number</th>
                        <th>Role</th>
                        <th>Reset Password</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) {
                        $badge = $badges[$row['status']] ?? 'bg-secondary';
                        $label = ucwords(str_replace('_', ' ', $row['status']));
                    ?>
                        <tr>
                            <td data-label="Username" class="fw-semibold">
                                <span>
                                    <?php echo htmlspecialchars($row['username']) ?>
                                    <?php if (!empty($row['reset_requested'])) { ?>
                                        <span class="badge bg-warning text-dark ms-1">Reset requested</span>
                                    <?php } ?>
                                </span>
                            </td>
                            <td data-label="Address"><?php echo htmlspecialchars($row['address']) ?></td>
                            <td data-label="Contact"><?php echo htmlspecialchars($row['contact_number']) ?></td>
                            <td data-label="Role"><span class="badge <?php echo $badge ?>"><?php echo htmlspecialchars($label) ?></span></td>
                            <td data-label="Reset">
                                <?php if ($row['status'] == "admin") { ?>
                                    <button class="btn btn-secondary btn-reset" disabled>Reset Password</button>
                                <?php } else { ?>
                                    <form method="post" onsubmit="return confirm('Reset password for this account?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="reset_id" value="<?php echo (int) $row['ID']; ?>">
                                        <button type="submit" class="btn btn-warning btn-reset">Reset Password</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require_once "admin_sidebar_end.php"; // [NOTIFICATIONS] added: closes the sidebar layout ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>