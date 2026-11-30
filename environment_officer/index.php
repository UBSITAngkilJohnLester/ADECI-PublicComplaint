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

if (!isset($_SESSION['ID']) || $account['status'] != 'environment_officer') {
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
$department = "Environment";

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

    header("location:index.php");
    exit();
}

// complaints of this department, Pending first, oldest first
$prep = $pdo->prepare("SELECT complaints.*, accounts.username, a.firstname AS assigned_name,
        TIMESTAMPDIFF(HOUR, complaints.date_submitted, NOW()) AS wait_hours
    FROM complaints
    JOIN accounts ON complaints.acc_id = accounts.ID
    LEFT JOIN accounts a ON complaints.assigned_to = a.ID
    WHERE complaints.department = :department
    ORDER BY (complaints.assigned_to IS NULL AND complaints.status NOT IN ('Resolved', 'Rejected')) DESC,
        FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
$prep->execute([":department" => $department]);
$complaints = $prep->fetchAll();

// status counters (from the complaints already loaded)
$total = count($complaints);
$pending = 0;
$progress = 0;
$actiontaken = 0;
$resolved = 0;
$rejected = 0;

foreach ($complaints as $c) {
    if ($c['status'] == "Pending") {
        $pending++;
    }
    if ($c['status'] == "Under Investigation") {
        $progress++;
    }
    if ($c['status'] == "Action Taken") {
        $actiontaken++;
    }
    if ($c['status'] == "Resolved") {
        $resolved++;
    }
    if ($c['status'] == "Rejected") {
        $rejected++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kagawad (Environment)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/flatly/bootstrap.min.css" rel="stylesheet">
    <style>
        html { font-size: 112.5%; }
    </style>
    <link rel="stylesheet" href="../assets/css/barangay.css">
</head>
<body>
        <nav class="navbar bg-secondary-subtle sticky-top p-1">
            <div class="container-fluid d-flex justify-content-start gap-4">
                <a href="index.php" class="nav-item nav-link">Dashboard</a>
                <a href="feedback.php" class="nav-item nav-link">Feedback</a>
                <a href="acc.php" class="nav-item nav-link">Account</a>
                <a href="logout.php" class="nav-item nav-link ms-auto">Logout</a>
            </div>
        </nav>
    <div class="container-fluid p-4">
        <h1 class="mb-2">Barangay Camp 7: Service Monitoring System</h1>
        <hr>

        <h2 class="mb-4">Complaints</h2>

        <div class="row mb-4">
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-primary h-100">
                    <div class="card-body">
                        <h6 class="text-white">Total</h6>
                        <h2 class="text-white"><?php echo $total; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-warning h-100">
                    <div class="card-body">
                        <h6 class="text-white">Pending</h6>
                        <h2 class="text-white"><?php echo $pending; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-info h-100">
                    <div class="card-body">
                        <h6 class="text-white">Under Investigation</h6>
                        <h2 class="text-white"><?php echo $progress; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-secondary h-100">
                    <div class="card-body">
                        <h6 class="text-white">Action Taken</h6>
                        <h2 class="text-white"><?php echo $actiontaken; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-success h-100">
                    <div class="card-body">
                        <h6 class="text-white">Resolved</h6>
                        <h2 class="text-white"><?php echo $resolved; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card shadow-sm rounded p-3 bg-danger h-100">
                    <div class="card-body">
                        <h6 class="text-white">Rejected</h6>
                        <h2 class="text-white"><?php echo $rejected; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered align-middle">
                <tr>
                    <th>Reference No.</th>
                    <th>Sent By</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Assigned To</th>
                    <th>Deadline</th>
                    <th>Date</th>
                    <th>Photo</th>
                    <th>Actions</th>
                </tr>
                <?php if (count($complaints) == 0): ?>
                    <tr>
                        <td colspan="12">No complaints for this department.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($complaints as $c):
                    $unclaimed = ($c['assigned_to'] == '' && $c['status'] != 'Resolved' && $c['status'] != 'Rejected');
                ?>
                    <tr class="<?php echo $unclaimed ? 'table-warning' : ''; ?>">
                        <td><?php echo htmlspecialchars($c['reference_no']); ?></td>
                        <td><?php echo htmlspecialchars($c['username']); ?></td>
                        <td><?php echo htmlspecialchars($c['category']); ?></td>
                        <td><?php echo htmlspecialchars($c['description']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($c['street'] . ', ' . $c['barangay']); ?>
                            <?php if ($c['landmark'] != ''): ?>
                                <br>Near <?php echo htmlspecialchars($c['landmark']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>">
                                <?php echo htmlspecialchars($c['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $c['priority'] == '' ? 'Not set' : htmlspecialchars($c['priority']); ?></td>
                        <td>
                            <?php if ($c['assigned_to'] == $_SESSION['ID']): ?>
                                <span class="badge bg-success">Me</span>
                            <?php elseif ($c['assigned_to'] == ''): ?>
                                <?php if ($unclaimed): ?>
                                    <span class="badge <?php echo $c['wait_hours'] >= UNCLAIMED_ALERT_HOURS ? 'bg-danger' : 'bg-warning text-dark'; ?>">Unclaimed</span>
                                    <br><small>waiting <?php echo $c['wait_hours'] < 24 ? $c['wait_hours'] . ' hr' : floor($c['wait_hours'] / 24) . ' day' . (floor($c['wait_hours'] / 24) > 1 ? 's' : ''); ?></small>
                                    <form method="post" class="mt-1">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="claim_id" value="<?php echo (int) $c['ID']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Claim</button>
                                    </form>
                                <?php else: ?>
                                    Not assigned
                                <?php endif; ?>
                            <?php else: ?>
                                <?php echo htmlspecialchars($c['assigned_name']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($c['deadline'] == ''): ?>
                                Not set
                            <?php else: ?>
                                <?php echo date("M d, Y", strtotime($c['deadline'])); ?>
                                <?php if ($c['deadline'] < date("Y-m-d") && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                                    <br><span class="badge bg-danger fs-6">Overdue</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date("M d, Y", strtotime($c['date_submitted'])); ?></td>
                        <td>
                            <?php if ($c['photo_path'] != ''): ?>
                                <img src="../user/<?php echo htmlspecialchars($c['photo_path']); ?>" width="100" class="img-thumbnail">
                            <?php else: ?>
                                No photo
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="manage_edit_complaints.php">
                                <input type="hidden" name="manage_id" value="<?php echo $c['ID']; ?>">
                                <button type="submit" class="btn btn-primary btn-lg">Manage</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>