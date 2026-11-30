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

// complaints of this department, Pending first, oldest first
$prep = $pdo->prepare("SELECT complaints.*, accounts.username, a.firstname AS assigned_name
    FROM complaints
    JOIN accounts ON complaints.acc_id = accounts.ID
    LEFT JOIN accounts a ON complaints.assigned_to = a.ID
    WHERE complaints.department = :department
    ORDER BY FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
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

        <?php foreach ($complaints as $c): ?>
            <div class="c-card">
                <div class="c-card-head">
                    <h3><?php echo htmlspecialchars($c['category']); ?></h3>
                    <span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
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
                        Not assigned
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
                    <form method="post" action="manage_edit_complaints.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="manage_id" value="<?php echo $c['ID']; ?>">
                        <button type="submit" class="btn btn-primary btn-lg">Manage</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

    </div>
<?php require_once "sidebar_end.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>