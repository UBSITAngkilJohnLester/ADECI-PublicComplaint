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

if (!$account || $account['status'] != 'admin') {
	session_destroy();
	header("location:../index.php");
	exit();
}

if (empty($_SESSION['csrf'])) {
	$_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$filter = $_GET['action'] ?? '';
$where = '';
$params = [];
if ($filter == 'Claimed' || $filter == 'Released') {
	$where = "WHERE complaint_logs.action = ?";
	$params[] = $filter;
}

$roleNames = [
	'environment_officer' => 'Environment Officer',
	'health_officer' => 'Health Officer',
	'secretary' => 'Secretary'
];

$prep = $pdo->prepare("SELECT complaint_logs.*, accounts.firstname, accounts.lastname, accounts.username, accounts.status AS role,
		complaints.category, complaints.department
	FROM complaint_logs
	JOIN accounts ON complaint_logs.acc_id = accounts.ID
	LEFT JOIN complaints ON complaint_logs.complaint_id = complaints.ID
	$where
	ORDER BY complaint_logs.ID DESC
	LIMIT 200");
$prep->execute($params);
$rows = $prep->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Logs</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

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
						<li class="nav-item"><a class="nav-link" href="manage_accounts.php">Manage Accounts</a></li>
						<li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
						<li class="nav-item"><a class="nav-link active" href="admin_logs.php">Logs</a></li>
						<li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>

	<div class="container-fluid p-4">
		<h1>Activity Logs</h1>
		<p class="mb-3">Who claimed and who released complaints. Showing the latest 200.</p>

		<div class="d-flex gap-2 mb-3">
			<a href="admin_logs.php" class="btn <?php echo $filter == '' ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
			<a href="admin_logs.php?action=Claimed" class="btn <?php echo $filter == 'Claimed' ? 'btn-success' : 'btn-outline-success'; ?>">Claimed</a>
			<a href="admin_logs.php?action=Released" class="btn <?php echo $filter == 'Released' ? 'btn-warning' : 'btn-outline-warning'; ?>">Released</a>
		</div>

		<div class="table-responsive">
			<table class="table table-striped table-hover align-middle">
				<thead>
					<tr>
						<th>Date and Time</th>
						<th>Officer</th>
						<th>Role</th>
						<th>Action</th>
						<th>Reference No.</th>
						<th>Category</th>
						<th>Department</th>
					</tr>
				</thead>
				<tbody>
					<?php if (!$rows) { ?>
						<tr>
							<td colspan="7" class="text-center text-muted py-4">No activity yet.</td>
						</tr>
					<?php } ?>
					<?php foreach ($rows as $row) { ?>
						<tr>
							<td><?php echo date("M d, Y h:i A", strtotime($row['date_logged'])) ?></td>
							<td class="fw-semibold"><?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?> <small class="text-muted">(<?php echo htmlspecialchars($row['username']) ?>)</small></td>
							<td><?php echo htmlspecialchars($roleNames[$row['role']] ?? $row['role']) ?></td>
							<td>
								<span class="badge <?php echo $row['action'] == 'Claimed' ? 'bg-success' : 'bg-warning text-dark' ?>">
									<?php echo htmlspecialchars($row['action']) ?>
								</span>
							</td>
							<td><?php echo htmlspecialchars($row['reference_no']) ?></td>
							<td><?php echo $row['category'] === null ? '<span class="text-muted">(complaint deleted)</span>' : htmlspecialchars($row['category']) ?></td>
							<td><?php echo htmlspecialchars($row['department'] ?? '') ?></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>