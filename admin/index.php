
<?php
session_start();
require_once "../dbconn.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
	session_destroy();
	header("location:../index.php");
	exit();
}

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

$prepPending = $pdo->prepare("
	SELECT COUNT(*) FROM accounts
	WHERE status = 'user' AND verification_status = 'pending'
");
$prepPending->execute();
$pendingCount = (int) $prepPending->fetchColumn();

$prepReset = $pdo->prepare("
	SELECT COUNT(*) FROM accounts
	WHERE reset_requested IS NOT NULL
");
$prepReset->execute();
$resetCount = (int) $prepReset->fetchColumn();

$prepTotal = $pdo->prepare("SELECT COUNT(*) FROM accounts");
$prepTotal->execute();
$totalAccounts = (int) $prepTotal->fetchColumn();

$prepActive = $pdo->prepare("
	SELECT COUNT(*) FROM accounts
	WHERE status != 'user'
	OR (status = 'user' AND verification_status = 'approved')
");
$prepActive->execute();
$activeCount = (int) $prepActive->fetchColumn();

$requestCount = $pendingCount + $resetCount;

$accountRows = [
	['Total Accounts', $totalAccounts, 'var(--navy, #0b2a5b)'],
	['Pending Accounts', $pendingCount, 'var(--gold, #f1b600)'],
	['Active Accounts', $activeCount, 'var(--green, #2e7d4f)'],
	['Account Requests', $requestCount, 'var(--sky, #8ec9e6)']
];

// Account breakdown by role
$prepRoles = $pdo->prepare("
	SELECT status, COUNT(*) AS total
	FROM accounts
	GROUP BY status
	ORDER BY status
");
$prepRoles->execute();
$roleResults = $prepRoles->fetchAll();

$roleLabels = [
	'admin' => 'Admin',
	'barangay_captain' => 'Barangay Captain',
	'secretary' => 'Secretary',
	'environment_officer' => 'Environment Officer',
	'health_officer' => 'Health Officer',
	'user' => 'Resident Accounts'
];

$roleColors = [
	'admin' => '#dc3545',
	'barangay_captain' => '#0d6efd',
	'secretary' => '#6c757d',
	'environment_officer' => '#198754',
	'health_officer' => '#0dcaf0',
	'user' => '#f1b600'
];

$roleRows = [];

$prepRecent = $pdo->prepare("
    SELECT * FROM accounts
    ORDER BY ID DESC
    LIMIT 5
");
$prepRecent->execute();
$recentAccounts = $prepRecent->fetchAll();

foreach ($roleResults as $r) {
	$status = $r['status'];

	$roleRows[] = [
		$roleLabels[$status] ?? ucwords(str_replace('_', ' ', $status)),
		(int) $r['total'],
		$roleColors[$status] ?? '#0b2a5b'
	];
}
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

	<style>
		.dashboard-overview {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 1.25rem;
			align-items: stretch;
		}

		.dashboard-overview .card {
			margin-bottom: 0;
			height: 100%;
		}

		.side-stat {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 1rem;
			padding: .6rem 1rem;
			margin-bottom: .6rem;
			background: #f8f6f0;
			border-left: 6px solid var(--navy, #0b2a5b);
			border-radius: 8px;
		}

		.side-stat span {
			font-size: 1.15rem;
			font-weight: 600;
			color: var(--navy, #0b2a5b);
		}

		.side-stat strong {
			font-size: 1.9rem;
			line-height: 1;
			color: var(--navy, #0b2a5b);
		}

		.side-buttons {
			margin-top: 1rem;
			padding-top: 1rem;
			border-top: 1px solid var(--line, #ddd);
		}

		.side-buttons .btn {
			display: flex;
			width: fit-content;
			margin-bottom: .7rem;
		}

		@media (max-width: 900px) {
			.dashboard-overview {
				grid-template-columns: minmax(0, 1fr);
			}
		}
	</style>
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
						<li class="nav-item"><a class="nav-link" href="activity_logs.php">Activity Logs</a></li>
						<li class="nav-item"><a class="nav-link" href="manage_accounts.php">Manage Accounts</a></li>
						<li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
						<li class="nav-item"><a class="nav-link" href="retention.php">Complaint Deletion</a></li>
						<li class="nav-item"><a class="nav-link" href="recycle_bin.php">Recycle Bin</a></li>
						<li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>

	<div class="container-fluid p-4">

		<?php if ($pendingCount > 0) { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
				<span>
					<strong><?php echo $pendingCount; ?></strong>
					registration<?php echo $pendingCount > 1 ? 's' : ''; ?>
					waiting for approval.
				</span>

				<a href="pending_accounts.php" class="btn btn-primary btn-sm">Review</a>
			</div>
		<?php } ?>

		<?php if ($resetCount > 0) { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
				<span>
					<strong><?php echo $resetCount; ?></strong>
					password reset request<?php echo $resetCount > 1 ? 's' : ''; ?>.
				</span>

				<a href="manage_accounts.php" class="btn btn-primary btn-sm">Review</a>
			</div>
		<?php } ?>

		<h2 class="mb-3">Account Overview</h2>

		<!-- Both overview cards share ONE grid container -->
		<div class="dashboard-overview mb-4">

			<!-- Accounts Summary -->
			<div class="card p-3">
				<h3 class="mt-0">Accounts</h3>

				<?php foreach ($accountRows as $r) { ?>
					<div class="side-stat" style="border-left-color: <?php echo $r[2]; ?>;">
						<span><?php echo htmlspecialchars($r[0]); ?></span>
						<strong><?php echo $r[1]; ?></strong>
					</div>
				<?php } ?>

				<div class="mb-3 p-3 d-flex gap-2">
				<a href="manage_accounts.php?action=add" class="btn btn-primary">+ Add Account</a>
    			
    			<a href="manage_accounts.php" class="btn btn-primary">
        		Manage Accounts</a>
				</div>

			</div>

			<!-- Account Breakdown by Role -->
			<div class="card p-3">
				<h3 class="mt-0">Accounts by Role</h3>

				<?php foreach ($roleRows as $r) { ?>
					<div class="side-stat" style="border-left-color: <?php echo $r[2]; ?>;">
						<span><?php echo htmlspecialchars($r[0]); ?></span>
						<strong><?php echo $r[1]; ?></strong>
					</div>
				<?php } ?>
			</div>
		</div>

		<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
		</div>

		<div class="table-responsive">
			<table class="table table-striped table-hover align-middle table-stack">
				<tbody>
					<?php if (!$rows) { ?>
						<tr>
							<td colspan="4" class="text-center text-muted py-4">
								No staff accounts yet.
							</td>
						</tr>
					<?php } ?>

					<?php foreach ($rows as $row) {
						$badge = $badges[$row['status']] ?? 'bg-secondary';
						$label = ucwords(str_replace('_', ' ', $row['status']));
					?>
					<?php } ?>
				</tbody>
			</table>
		</div>

	<div class="card p-3">
	    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
	        <h3 class="mt-0 mb-0">Recently Added Accounts</h3>
	        <a href="manage_accounts.php" class="btn btn-primary btn-sm">
	            View All Accounts
	        </a>
	    </div>

	    <div class="table-responsive">
	        <table class="table table-striped table-hover align-middle">
	            <thead>
	                <tr>
	                    <th>Account ID</th>
	                    <th>Username</th>
	                    <th>Role</th>
	                    <th>Status</th>
	                </tr>
	            </thead>

	            <tbody>
	                <?php if (!$recentAccounts) { ?>
	                    <tr>
	                        <td colspan="4" class="text-center text-muted py-4">
	                            No accounts found.
	                        </td>
	                    </tr>
	                <?php } ?>

	                <?php foreach ($recentAccounts as $row) {
	                    $badge = $badges[$row['status']] ?? 'bg-secondary';
	                    $label = ucwords(str_replace('_', ' ', $row['status']));
	                ?>
	                    <tr>
	                        <td><?php echo htmlspecialchars($row['ID']); ?></td>
	                        <td><?php echo htmlspecialchars($row['username']); ?></td>
	                        <td><?php echo htmlspecialchars($label); ?></td>
	                        <td>
	                            <span class="badge <?php echo $badge; ?>">
	                                <?php echo htmlspecialchars($row['status']); ?>
	                            </span>
	                        </td>
	                    </tr>
	                <?php } ?>
	            </tbody>
	        </table>
	    </div>
	</div>



	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IE0hB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>

</body>
</html>
