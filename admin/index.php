<?php
session_start();
require_once "../dbconn.php";

<<<<<<< HEAD
=======
// check the session BEFORE using it in a query
if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
	session_destroy();
	header("location:../index.php");
	exit();
}

// badge colour per role
$badges = [
	'admin'               => 'bg-danger',
	'barangay_captain'    => 'bg-primary',
	'secretary'           => 'bg-secondary',
	'environment_officer' => 'bg-success',
	'health_officer'      => 'bg-info',
];

$prep = $pdo->prepare("SELECT * FROM accounts ORDER BY status");
$prep->execute();
$rows = $prep->fetchAll();

// registrations waiting for approval
$prepPending = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE status = 'user' AND verification_status = 'pending'");
$prepPending->execute();
$pendingCount = (int) $prepPending->fetchColumn();

// password reset requests
$prepReset = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE reset_requested IS NOT NULL");
$prepReset->execute();
$resetCount = (int) $prepReset->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin Dashboard</title>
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
						<li class="nav-item"><a class="nav-link active" href="index.php">Dashboard</a></li>
						<li class="nav-item"><a class="nav-link" href="manage_accounts.php">Manage Accounts</a></li>
						<li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
						<li class="nav-item"><a class="nav-link" href="retention.php">Complaint Deletion</a></li>
						<li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>

	<div class="container-fluid p-4">
		<h1>Admin Dashboard</h1>

		<?php if ($pendingCount > 0) { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
				<span><strong><?php echo $pendingCount ?></strong> registration<?php echo $pendingCount > 1 ? 's' : '' ?> waiting for approval.</span>
				<a href="pending_accounts.php" class="btn btn-primary btn-sm">Review</a>
			</div>
		<?php } ?>

		<?php if ($resetCount > 0) { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
				<span><strong><?php echo $resetCount ?></strong> password reset request<?php echo $resetCount > 1 ? 's' : '' ?>.</span>
				<a href="manage_accounts.php" class="btn btn-primary btn-sm">Review</a>
			</div>
		<?php } ?>

		<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
			<h2 class="mb-0 mt-0">Staff Accounts</h2>
			<div class="d-flex flex-wrap gap-2">
				<a href="add_acc.php" class="btn btn-primary">+ New Account</a>
				<a href="manage_accounts.php" class="btn btn-primary">Manage</a>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-striped table-hover align-middle table-stack">
				<thead>
					<tr>
						<th>Username</th>
						<th>Address</th>
						<th>Contact Number</th>
						<th>Role</th>
					</tr>
				</thead>
				<tbody>
					<?php if (!$rows) { ?>
						<tr>
							<td colspan="4" class="text-center text-muted py-4">No staff accounts yet.</td>
						</tr>
					<?php } ?>
					<?php foreach ($rows as $row) {
						$badge = $badges[$row['status']] ?? 'bg-secondary';
						$label = ucwords(str_replace('_', ' ', $row['status']));
					?>
						<tr>
							<td data-label="Username" class="fw-semibold"><?php echo htmlspecialchars($row['username']) ?></td>
							<td data-label="Address"><?php echo htmlspecialchars($row['address']) ?></td>
							<td data-label="Contact"><?php echo htmlspecialchars($row['contact_number']) ?></td>
							<td data-label="Role"><span class="badge <?php echo $badge ?>"><?php echo htmlspecialchars($label) ?></span></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>