<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

<<<<<<< HEAD
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'barangay_captain') {
=======
if (!isset($_SESSION['ID'])) {
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
	session_destroy();
	header("location:../index.php");
	exit();
}

<<<<<<< HEAD
=======
//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'barangay_captain') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

// turns a number of hours into text like "1d 4h" or "35m"
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
function format_hours($hours)
{
	if ($hours === null) {
		return '-';
	}
	$hours = (float)$hours;
	$minutes = round($hours * 60);
	if ($minutes < 60) {
		return $minutes . "m";
	}
	$days = floor($minutes / 1440);
	$hrs = floor(($minutes % 1440) / 60);
	if ($days > 0) {
		return $days . "d " . $hrs . "h";
	}
	return $hrs . "h " . ($minutes % 60) . "m";
}

$prep = $pdo->prepare("SELECT
		AVG(TIMESTAMPDIFF(MINUTE, date_submitted, date_responded)) / 60 AS avg_response,
		AVG(TIMESTAMPDIFF(MINUTE, date_submitted, date_resolved)) / 60 AS avg_resolution
	FROM complaints");
$prep->execute();
$times = $prep->fetch();

$prep = $pdo->prepare("SELECT c.department,
		COUNT(DISTINCT c.ID) AS total,
		COUNT(DISTINCT CASE WHEN c.status = 'Resolved' THEN c.ID END) AS resolved,
		AVG(TIMESTAMPDIFF(MINUTE, c.date_submitted, c.date_responded)) / 60 AS avg_response,
		AVG(f.satisfaction_rating) AS avg_feedback
	FROM complaints c
	LEFT JOIN feedback f ON f.complaint_id = c.ID
	GROUP BY c.department
	ORDER BY c.department");
$prep->execute();
$departments = $prep->fetchAll();

<<<<<<< HEAD
=======
// Task 6.4: unresolved complaints (Pending / Under Investigation / Action Taken), oldest first
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
$prep = $pdo->prepare("SELECT complaints.*, accounts.username
	FROM complaints
	JOIN accounts ON complaints.acc_id = accounts.ID
	WHERE complaints.status IN ('Pending', 'Under Investigation', 'Action Taken')
	ORDER BY complaints.date_submitted ASC, complaints.ID ASC");
$prep->execute();
$unresolved = $prep->fetchAll();

$today = date("Y-m-d");
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Monitoring</title>

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
</head>
<body>
<?php $pageWidth = 'wide'; require_once "sidebar.php"; ?>
	<div class="container-fluid p-4">

	<h1>Monitoring</h1>

	<h3 class="mb-2">Response and Resolution Time</h3>
	<table class="table table-striped table-bordered text-center mb-4">
		<tr>
			<th>Average Response Time</th>
			<th>Average Resolution Time</th>
		</tr>
		<tr>
			<td><?php echo format_hours($times['avg_response']); ?></td>
			<td><?php echo format_hours($times['avg_resolution']); ?></td>
		</tr>
	</table>

	<h3 class="mb-2">Department Performance</h3>
	<div class="table-responsive mb-4">
		<table class="table table-striped table-bordered text-center">
			<tr>
				<th>Department</th>
				<th>Complaints</th>
				<th>Resolved</th>
				<th>Avg. Response Time</th>
				<th>Avg. Feedback (out of 5)</th>
			</tr>
			<?php if (count($departments) == 0): ?>
				<tr>
					<td colspan="5">No complaints yet.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($departments as $d): ?>
				<tr>
					<td><?php echo htmlspecialchars($d['department']); ?></td>
					<td><?php echo $d['total']; ?></td>
					<td><?php echo $d['resolved']; ?></td>
					<td><?php echo format_hours($d['avg_response']); ?></td>
					<td><?php echo $d['avg_feedback'] !== null ? round($d['avg_feedback'], 1) : '-'; ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>

	<h3 class="mb-2">Needs Attention</h3>
<<<<<<< HEAD
	<p>Unfinished complaints, oldest first. Overdue ones are marked.</p>
=======
	<p>Pending, Under Investigation and Action Taken complaints, oldest first. Overdue ones are marked.</p>
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
	<div class="table-responsive">
		<table class="table table-striped table-bordered align-middle text-center">
			<tr>
				<th>Reference No.</th>
				<th>Department</th>
				<th>Category</th>
				<th>Status</th>
				<th>Submitted</th>
				<th>Deadline</th>
				<th>Actions</th>
			</tr>
			<?php if (count($unresolved) == 0): ?>
				<tr>
					<td colspan="7">Nothing needs attention.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($unresolved as $u): ?>
				<?php $overdue = (!empty($u['deadline']) && $u['deadline'] < $today); ?>
				<tr>
					<td><?php echo htmlspecialchars($u['reference_no']); ?></td>
					<td><?php echo htmlspecialchars($u['department']); ?></td>
					<td><?php echo htmlspecialchars($u['category']); ?></td>
					<td><?php echo htmlspecialchars($u['status']); ?></td>
					<td><?php echo date("M d, Y", strtotime($u['date_submitted'])); ?></td>
					<td>
						<?php if (!empty($u['deadline'])): ?>
							<?php if ($overdue): ?>
								<mark><?php echo date("M d, Y", strtotime($u['deadline'])); ?> (OVERDUE)</mark>
							<?php else: ?>
								<?php echo date("M d, Y", strtotime($u['deadline'])); ?>
							<?php endif; ?>
						<?php else: ?>
							-
						<?php endif; ?>
					</td>
					<td>
						<form method="post" action="manage_edit_complaints.php">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="manage_id" value="<?php echo $u['ID']; ?>">
							<button type="submit">Manage</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>
	</div>
<?php require_once "sidebar_end.php"; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>