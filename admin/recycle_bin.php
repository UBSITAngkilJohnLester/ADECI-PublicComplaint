<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";
require_once "../update_photos.php";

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

// Closed complaints older than the retention period.
// A complaint counts as closed from the day it was resolved (or answered, if it was rejected).
$cutoff = date("Y-m-d H:i:s", strtotime("-" . RETENTION_MONTHS . " months"));

function old_complaints($pdo, $cutoff)
{
	$prep = $pdo->prepare("SELECT ID, reference_no, category, department, status, photo_path,
			COALESCE(date_resolved, date_responded, date_submitted) AS closed_at
		FROM complaints
		WHERE status IN ('Resolved', 'Rejected')
		AND COALESCE(date_resolved, date_responded, date_submitted) < :cutoff
		ORDER BY closed_at ASC");
	$prep->execute([":cutoff" => $cutoff]);
	return $prep->fetchAll();
}

$message = '';

// The admin pressed the button: move the old complaints to the Recycle Bin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_old'])) {
	csrf_check();

	// look the list up again here, never trust what the page showed
	$old = old_complaints($pdo, $cutoff);
	$ids = array_column($old, 'ID');

	if ($ids) {
		$pdo->beginTransaction();
		try {
			$getComplaint = $pdo->prepare("SELECT * FROM complaints WHERE ID = ?");
			$getFeedback  = $pdo->prepare("SELECT * FROM feedback WHERE complaint_id = ?");
			$getPhotos    = $pdo->prepare("SELECT * FROM complaint_update_photos WHERE complaint_id = ?");

			$toBin = $pdo->prepare("INSERT INTO recycle_bin
				(reference_no, category, department, status, reason, complaint_data, feedback_data, photos_data, deleted_by)
				VALUES (?, ?, ?, ?, 'retention', ?, ?, ?, ?)");
			$log = $pdo->prepare("INSERT INTO deletion_log (reference_no, category, department, status, deleted_by, reason)
				VALUES (?, ?, ?, ?, ?, 'retention')");

			$delFeedback  = $pdo->prepare("DELETE FROM feedback WHERE complaint_id = ?");
			$delPhotos    = $pdo->prepare("DELETE FROM complaint_update_photos WHERE complaint_id = ?");
			$delComplaint = $pdo->prepare("DELETE FROM complaints WHERE ID = ? AND status IN ('Resolved', 'Rejected')");

			foreach ($ids as $id) {
				$getComplaint->execute([$id]);
				$complaint = $getComplaint->fetch();
				$getFeedback->execute([$id]);
				$feedback = $getFeedback->fetchAll();
				$getPhotos->execute([$id]);
				$photos = $getPhotos->fetchAll();

				// everything about the complaint is packed in the bin, so it can be put back as it was
				$toBin->execute([
					$complaint['reference_no'],
					$complaint['category'],
					$complaint['department'],
					$complaint['status'],
					json_encode($complaint, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
					json_encode($feedback, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
					json_encode($photos, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
					$_SESSION['ID']
				]);
				$log->execute([$complaint['reference_no'], $complaint['category'], $complaint['department'], $complaint['status'], $_SESSION['ID']]);

				// feedback and officer photos first, because they belong to the complaint
				$delFeedback->execute([$id]);
				$delPhotos->execute([$id]);
				$delComplaint->execute([$id]);
			}
			$pdo->commit();

			// the photo and video files stay where they are until the bin is emptied
			$message = count($ids) . " old complaint" . (count($ids) > 1 ? "s were" : " was") . " moved to the Recycle Bin.";
		} catch (Exception $e) {
			$pdo->rollBack();
			$message = "Something went wrong. Nothing was moved.";
		}
	}
}

$old = old_complaints($pdo, $cutoff);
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
			<div class="alert alert-info"><?php echo htmlspecialchars($message) ?></div>
		<?php } ?>

		<?php if (!$old) { ?>
			<div class="alert alert-success">Nothing to delete. There are no closed complaints older than <?php echo (int) RETENTION_MONTHS; ?> months.</div>
		<?php } else { ?>
			<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
				<span><strong><?php echo count($old) ?></strong> complaint<?php echo count($old) > 1 ? 's are' : ' is' ?> past the retention period. Deleting cannot be undone, so export the database first.</span>
				<form method="post" class="m-0" onsubmit="return confirm('Delete <?php echo count($old) ?> old complaint(s), their feedback, and their photos? This cannot be undone.');">
					<?php echo csrf_field(); ?>
					<button type="submit" name="delete_old" class="btn btn-danger">Delete <?php echo count($old) ?> old complaint<?php echo count($old) > 1 ? 's' : '' ?></button>
				</form>
			</div>

			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead>
						<tr>
							<th>Reference No.</th>
							<th>Category</th>
							<th>Status</th>
							<th>Closed On</th>
							<th>Photo</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($old as $c) { ?>
							<tr>
								<td><?php echo htmlspecialchars($c['reference_no']) ?></td>
								<td><?php echo htmlspecialchars($c['category']) ?></td>
								<td><?php echo htmlspecialchars($c['status']) ?></td>
								<td><?php echo date("M d, Y", strtotime($c['closed_at'])) ?></td>
								<td><?php echo $c['photo_path'] != '' ? 'Yes' : 'No' ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
		<?php } ?>
	</div>

	<?php require_once "admin_sidebar_end.php"; // [NOTIFICATIONS] added: closes the sidebar layout ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>
