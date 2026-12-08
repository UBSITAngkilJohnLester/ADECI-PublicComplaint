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

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['approve_id']) || isset($_POST['reject_id']))) {
	csrf_check();

	$approving = isset($_POST['approve_id']);
	$targetId = (int) ($approving ? $_POST['approve_id'] : $_POST['reject_id']);

	// only pending resident accounts can be approved or rejected here
	$prep = $pdo->prepare("SELECT firstname, lastname, contact_number FROM accounts WHERE ID = ? AND status = 'user' AND verification_status = 'pending'");
	$prep->execute([$targetId]);
	$target = $prep->fetch();

	if ($target) {
		$fullName = htmlspecialchars($target['firstname'] . ' ' . $target['lastname']);

		if ($approving) {
			$prep = $pdo->prepare("UPDATE accounts SET verification_status = 'approved' WHERE ID = ?");
			$prep->execute([$targetId]);
			// [NOTIFICATIONS] added: tell the resident their account was approved
			notify_user($pdo, $targetId, 'registration_approved', 'Your account was approved', 'Welcome! Your account was approved and you can now file and track complaints.', 'user/index.php');
			$message = "<strong>$fullName</strong> was approved and can now log in.";
		} else {
			try {
				$pdo->beginTransaction();
				$prep = $pdo->prepare("INSERT INTO rejected_registrations (contact_number, rejected_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE rejected_at = NOW()");
				$prep->execute([$target['contact_number']]);

				$prep = $pdo->prepare("DELETE FROM accounts WHERE ID = ? AND status = 'user' AND verification_status = 'pending'");
				$prep->execute([$targetId]);

				$pdo->commit();
				$message = "<strong>$fullName</strong>'s registration was rejected and removed. They can register again after the waiting period.";
				$messageType = 'warning';
			} catch (Exception $e) {
				$pdo->rollBack();
				$message = "Something went wrong. The registration was not changed.";
				$messageType = 'danger';
			}
		}
	}
}

$prep = $pdo->prepare("SELECT * FROM accounts WHERE status = 'user' AND verification_status = 'pending' ORDER BY ID DESC");
$prep->execute();
$rows = $prep->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Approvals</title>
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
						<li class="nav-item"><a class="nav-link" href="manage_accounts.php">Manage Accounts</a></li>
						<li class="nav-item"><a class="nav-link active" href="pending_accounts.php">Approvals</a></li>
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
		<h1>Resident Approvals</h1>

		<?php if ($message) { ?>
			<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
				<?php echo $message; ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
		<?php } ?>

		<p class="mb-3">Approve a registration only after confirming the person lives in Barangay Camp 7. A rejected registration is removed, and the person can register again after a waiting period.</p>

		<div class="table-responsive">
			<table class="table table-striped table-hover align-middle">
				<thead>
					<tr>
						<th>Name</th>
						<th>Username</th>
						<th>Address</th>
						<th>Contact Number</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php if (!$rows) { ?>
						<tr>
							<td colspan="5" class="text-center text-muted py-4">No registrations waiting for approval.</td>
						</tr>
					<?php } ?>
					<?php foreach ($rows as $row) { ?>
						<tr>
							<td class="fw-semibold"><?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></td>
							<td><?php echo htmlspecialchars($row['username']) ?></td>
							<td><?php echo htmlspecialchars($row['address']) ?></td>
							<td><?php echo htmlspecialchars($row['contact_number']) ?></td>
							<td>
								<form method="post" class="d-flex gap-1">
									<?php echo csrf_field(); ?>
									<button type="submit" name="approve_id" value="<?php echo (int) $row['ID']; ?>" class="btn btn-success btn-reset">Approve</button>
									<button type="submit" name="reject_id" value="<?php echo (int) $row['ID']; ?>" class="btn btn-danger btn-reset" onclick="return confirm('Reject and remove this registration?');">Reject</button>
								</form>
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