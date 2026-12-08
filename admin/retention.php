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

// A complaint counts as closed from the day it was resolved (or answered, if it was rejected).
// Closed complaints older than the retention period are flagged for the admin.
$cutoff = date("Y-m-d H:i:s", strtotime("-" . RETENTION_MONTHS . " months"));

// closed complaints older than the retention period
function old_complaints($pdo, $cutoff)
{
	$prep = $pdo->prepare("SELECT ID FROM complaints
		WHERE status IN ('Resolved', 'Rejected')
		AND COALESCE(date_resolved, date_responded, date_submitted) < :cutoff");
	$prep->execute([":cutoff" => $cutoff]);
	return $prep->fetchAll();
}

// Moves ONE closed complaint to the Recycle Bin, with its feedback and the officers' photos.
// The photo and video files stay where they are until the bin is emptied.
// (the caller starts and commits the transaction)
function move_to_bin(PDO $pdo, int $id, string $reason, int $adminId): ?string
{
	$prep = $pdo->prepare("SELECT * FROM complaints WHERE ID = ? AND status IN ('Resolved', 'Rejected')");
	$prep->execute([$id]);
	$complaint = $prep->fetch();

	// open complaints are never moved
	if (!$complaint) {
		return null;
	}

	$prep = $pdo->prepare("SELECT * FROM feedback WHERE complaint_id = ?");
	$prep->execute([$id]);
	$feedback = $prep->fetchAll();

	$prep = $pdo->prepare("SELECT * FROM complaint_update_photos WHERE complaint_id = ?");
	$prep->execute([$id]);
	$photos = $prep->fetchAll();

	// everything about the complaint is packed in the bin, so it can be put back as it was
	$pdo->prepare("INSERT INTO recycle_bin
		(reference_no, category, department, status, reason, complaint_data, feedback_data, photos_data, deleted_by)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")->execute([
		$complaint['reference_no'],
		$complaint['category'],
		$complaint['department'],
		$complaint['status'],
		$reason,
		json_encode($complaint, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
		json_encode($feedback, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
		json_encode($photos, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
		$adminId
	]);

	$pdo->prepare("INSERT INTO deletion_log (reference_no, category, department, status, deleted_by, reason)
		VALUES (?, ?, ?, ?, ?, ?)")->execute([
		$complaint['reference_no'],
		$complaint['category'],
		$complaint['department'],
		$complaint['status'],
		$adminId,
		$reason
	]);

	// feedback and officer photos first, because they belong to the complaint
	$pdo->prepare("DELETE FROM feedback WHERE complaint_id = ?")->execute([$id]);
	$pdo->prepare("DELETE FROM complaint_update_photos WHERE complaint_id = ?")->execute([$id]);
	$pdo->prepare("DELETE FROM complaints WHERE ID = ? AND status IN ('Resolved', 'Rejected')")->execute([$id]);

	return $complaint['reference_no'];
}

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_check();

	// ---------- move ONE complaint ----------
	if (isset($_POST['move_id'])) {
		$pdo->beginTransaction();
		try {
			$ref = move_to_bin($pdo, (int) $_POST['move_id'], 'admin', (int) $_SESSION['ID']);
			$pdo->commit();

			if ($ref === null) {
				$message = "That complaint could not be moved. It may still be open.";
				$messageType = 'warning';
			} else {
				$message = "Complaint " . $ref . " was moved to the Recycle Bin.";
			}
		} catch (Exception $e) {
			$pdo->rollBack();
			$message = "Something went wrong. Nothing was moved.";
			$messageType = 'danger';
		}
	}

	// ---------- move ALL the old ones ----------
	if (isset($_POST['delete_old'])) {
		// look the list up again here, never trust what the page showed
		$ids = array_column(old_complaints($pdo, $cutoff), 'ID');

		if ($ids) {
			$pdo->beginTransaction();
			try {
				$moved = 0;
				foreach ($ids as $id) {
					if (move_to_bin($pdo, (int) $id, 'retention', (int) $_SESSION['ID']) !== null) {
						$moved++;
					}
				}
				$pdo->commit();
				$message = $moved . " old complaint" . ($moved == 1 ? " was" : "s were") . " moved to the Recycle Bin.";
			} catch (Exception $e) {
				$pdo->rollBack();
				$message = "Something went wrong. Nothing was moved.";
				$messageType = 'danger';
			}
		}
	}
}

// how many are past the retention period (for the warning and the shortcut button)
$oldCount = count(old_complaints($pdo, $cutoff));

// the closed complaints, oldest first, so the flagged ones are on top
$prep = $pdo->prepare("SELECT ID, reference_no, category, status,
		COALESCE(date_resolved, date_responded, date_submitted) AS closed_at
	FROM complaints
	WHERE status IN ('Resolved', 'Rejected')
	ORDER BY closed_at ASC, ID ASC
	LIMIT 50");
$prep->execute();
$closed = $prep->fetchAll();

$statusBadge = [
	'Resolved' => 'bg-success',
	'Rejected' => 'bg-danger',
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Complaint Deletion</title>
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
						<li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
						<li class="nav-item"><a class="nav-link active" href="retention.php">Complaint Deletion</a></li>
						<li class="nav-item"><a class="nav-link" href="recycle_bin.php">Recycle Bin</a></li>
						<li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>
	<?php } // [NOTIFICATIONS] added: end of the switched-off navbar ?>

	<div class="container-fluid p-4">
		<h1>Complaint Deletion</h1>

		<?php if ($message != '') { ?>
			<div class="alert alert-<?php echo $messageType ?>"><?php echo htmlspecialchars($message) ?></div>
		<?php } ?>

		<?php if ($oldCount > 0) { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
				<span><strong><?php echo $oldCount ?></strong> complaint<?php echo $oldCount > 1 ? 's have' : ' has' ?> been closed for over <?php echo (int) RETENTION_MONTHS; ?> months.</span>
				<form method="post" class="m-0" onsubmit="return confirm('Move <?php echo $oldCount ?> old complaint(s) to the Recycle Bin?');">
					<?php echo csrf_field(); ?>
					<button type="submit" name="delete_old" class="btn btn-warning">Move all <?php echo $oldCount ?> to the Recycle Bin</button>
				</form>
			</div>
		<?php } ?>

		<?php if (!$closed) { ?>
			<div class="alert alert-success">There are no closed complaints.</div>
		<?php } else { ?>
			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead>
						<tr>
							<th>Reference No.</th>
							<th>Category</th>
							<th>Status</th>
							<th>Closed On</th>
							<th>Age</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($closed as $c) {
							$closedAt = strtotime($c['closed_at']);
							$days = max(0, (int) floor((time() - $closedAt) / 86400));
							$isOld = $closedAt < strtotime($cutoff);
						?>
							<tr>
								<td><?php echo htmlspecialchars($c['reference_no']) ?></td>
								<td><?php echo htmlspecialchars($c['category']) ?></td>
								<td><span class="badge <?php echo $statusBadge[$c['status']] ?? 'bg-secondary' ?>"><?php echo htmlspecialchars($c['status']) ?></span></td>
								<td><?php echo date("M d, Y", $closedAt) ?></td>
								<td>
									<?php echo $days ?> day<?php echo $days == 1 ? '' : 's' ?>
									<?php if ($isOld) { ?>
										<span class="badge bg-danger">Over <?php echo (int) RETENTION_MONTHS; ?> months</span>
									<?php } ?>
								</td>
								<td>
									<form method="post" class="m-0" onsubmit="return confirm('Move this complaint to the Recycle Bin?');">
										<?php echo csrf_field(); ?>
										<input type="hidden" name="move_id" value="<?php echo (int) $c['ID'] ?>">
										<button type="submit" class="btn btn-outline-danger btn-sm">Move to Recycle Bin</button>
									</form>
								</td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<p class="text-muted"><small>Showing 50 closed complaints.</small></p>
		<?php } ?>
	</div>

	<?php require_once "admin_sidebar_end.php"; // [NOTIFICATIONS] added: closes the sidebar layout ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>