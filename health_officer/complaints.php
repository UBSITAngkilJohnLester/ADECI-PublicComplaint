<?php
session_start();
require_once "../dbconn.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'health_officer') {
    session_destroy();
    header("location:../index.php");
    exit();
}

require_once "../check_password.php";

$badge = [
    'Pending' => 'bg-warning text-white',
    'Under Investigation' => 'bg-info text-white',
    'Action Taken' => 'bg-primary text-white',
    'Resolved' => 'bg-success text-white',
    'Rejected' => 'bg-danger text-white'
];

// this officer's department is fixed (must match complaints.department exactly)
$department = "Health and Sanitation";

// CSRF token (same one the update page uses)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Claim button: the officer takes an unclaimed complaint of this department
if (isset($_POST['claim_id'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $claimId = (int) $_POST['claim_id'];

    // the WHERE makes sure only ONE officer can win the claim
    $claim = $pdo->prepare("UPDATE complaints SET assigned_to = :me
        WHERE ID = :id AND department = :department AND assigned_to IS NULL
        AND status NOT IN ('Resolved', 'Rejected')");
    $claim->execute([":me" => $_SESSION['ID'], ":id" => $claimId, ":department" => $department]);

    // write it in the logs (only if the claim really happened)
    if ($claim->rowCount() == 1) {
        $log = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, reference_no, acc_id, action)
            SELECT ID, reference_no, :me, 'Claimed' FROM complaints WHERE ID = :id");
        $log->execute([":me" => $_SESSION['ID'], ":id" => $claimId]);
    }

    header("location:complaints.php");
    exit();
}

// complaints of this department, Pending first, oldest first
$prep = $pdo->prepare("SELECT complaints.*, accounts.username, a.firstname AS assigned_name,
        TIMESTAMPDIFF(HOUR, complaints.date_submitted, NOW()) AS wait_hours,
        (SELECT COUNT(*) FROM feedback WHERE feedback.complaint_id = complaints.ID AND feedback.resolution_status = 'no') AS not_resolved
    FROM complaints
    JOIN accounts ON complaints.acc_id = accounts.ID
    LEFT JOIN accounts a ON complaints.assigned_to = a.ID
    WHERE complaints.department = :department
    ORDER BY (complaints.assigned_to IS NULL AND complaints.status NOT IN ('Resolved', 'Rejected')) DESC,
        FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
$prep->execute([":department" => $department]);
$complaints = $prep->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complaints</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/barangay.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
</head>
<body>
<?php require_once "sidebar.php"; ?>
    <div class="container-fluid p-4">

        <h1>Complaints</h1>
        <p class="fs-5 mb-1"><?php echo htmlspecialchars($department); ?></p>
        <p class="mb-3">Pending complaints are shown first.</p>

        <?php if (count($complaints) == 0): ?>
            <p>No complaints for this department.</p>
        <?php endif; ?>

        <?php foreach ($complaints as $c):
            $unclaimed = ($c['assigned_to'] == '' && $c['status'] != 'Resolved' && $c['status'] != 'Rejected');
            $overdueClaim = $unclaimed && $c['wait_hours'] >= UNCLAIMED_ALERT_HOURS;
        ?>
            <div class="c-card"<?php if ($unclaimed): ?> style="border-left: 6px solid var(<?php echo $overdueClaim ? '--red' : '--gold'; ?>);"<?php endif; ?>>
                <div class="c-card-head">
                    <h3><?php echo htmlspecialchars($c['category']); ?></h3>
                    <span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
                    <?php if ($c['not_resolved'] > 0 && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                        <span class="badge fs-6 bg-danger">Citizen says not resolved</span>
                    <?php endif; ?>
                </div>

                <p class="fs-5 mt-2 mb-2"><?php echo htmlspecialchars($c['description']); ?></p>

                <p class="meta"><strong>Place:</strong> <?php echo htmlspecialchars($c['street'] . ', ' . $c['barangay']); ?><?php if ($c['landmark'] != ''): ?> (near <?php echo htmlspecialchars($c['landmark']); ?>)<?php endif; ?></p>
                <p class="meta">
                    <strong>Sent by:</strong> <?php echo htmlspecialchars($c['username']); ?>
                    &nbsp;&nbsp;
                    <strong>Date:</strong> <?php echo date("M d, Y", strtotime($c['date_submitted'])); ?>
                </p>
                <p class="meta">
                    <strong>Priority:</strong> <?php echo $c['priority'] == '' ? 'Not set' : htmlspecialchars($c['priority']); ?>
                    &nbsp;&nbsp;
                    <strong>Deadline:</strong>
                    <?php if ($c['deadline'] == ''): ?>
                        Not set
                    <?php else: ?>
                        <?php echo date("M d, Y", strtotime($c['deadline'])); ?>
                        <?php if ($c['deadline'] < date("Y-m-d") && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                            <span class="badge bg-danger fs-6">Overdue</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </p>
                <p class="meta">
                    <strong>Assigned to:</strong>
                    <?php if ($c['assigned_to'] == $_SESSION['ID']): ?>
                        <span class="badge bg-success">Me</span>
                    <?php elseif ($c['assigned_to'] == ''): ?>
                        <?php if ($unclaimed): ?>
                            <span class="badge <?php echo $overdueClaim ? 'bg-danger' : 'bg-warning text-dark'; ?>">Unclaimed</span>
                            <small>waiting <?php echo $c['wait_hours'] < 24 ? $c['wait_hours'] . ' hr' : floor($c['wait_hours'] / 24) . ' day' . (floor($c['wait_hours'] / 24) > 1 ? 's' : ''); ?></small>
                        <?php else: ?>
                            Not assigned
                        <?php endif; ?>
                    <?php else: ?>
                        <?php echo htmlspecialchars($c['assigned_name']); ?>
                    <?php endif; ?>
                </p>
                <?php if ($c['photo_path'] != ''): ?>
                    <p class="meta mb-1"><strong>Photo:</strong></p>
                    <img src="../user/<?php echo htmlspecialchars($c['photo_path']); ?>" width="140" class="img-thumbnail mb-2" alt="Photo of the problem">
                <?php endif; ?>
                <p class="meta small">Reference No.: <?php echo htmlspecialchars($c['reference_no']); ?></p>

                <div class="c-actions">
                    <?php if ($unclaimed): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="claim_id" value="<?php echo (int) $c['ID']; ?>">
                            <button type="submit" class="btn btn-success btn-lg">Claim</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($c['assigned_to'] == $_SESSION['ID']): ?>
                        <form method="post" action="manage_edit_complaints.php">
                            <input type="hidden" name="manage_id" value="<?php echo $c['ID']; ?>">
                            <button type="submit" class="btn btn-primary btn-lg">Manage</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

    </div>
<?php require_once "sidebar_end.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>