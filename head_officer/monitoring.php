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

if (!$account || $account['status'] != 'barangay_captain') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

// turns a number of hours into text like "1d 4h" or "35m"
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

// Task 6.2: average response time and resolution time
$prep = $pdo->prepare("SELECT
		AVG(TIMESTAMPDIFF(MINUTE, date_submitted, date_responded)) / 60 AS avg_response,
		AVG(TIMESTAMPDIFF(MINUTE, date_submitted, date_resolved)) / 60 AS avg_resolution
	FROM complaints");
$prep->execute();
$times = $prep->fetch();

// Task 6.3: department performance (one row per department)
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

// Task 6.4: unresolved complaints (Pending / Under Investigation / Action Taken), oldest first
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
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/officer.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<body>
	<?php $pageWidth = 'wide';
	require_once "sidebar.php"; ?>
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
			<table class="table table-striped table-bordered text-center table-stack">
				<thead>
					<tr>
						<th>Department</th>
						<th>Complaints</th>
						<th>Resolved</th>
						<th>Avg. Response Time</th>
						<th>Avg. Feedback (out of 5)</th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($departments) == 0): ?>
						<tr>
							<td colspan="5">No complaints yet.</td>
						</tr>
					<?php endif; ?>

					<?php foreach ($departments as $d): ?>
						<tr>
							<td data-label="Department">
								<?php echo htmlspecialchars($d['department']); ?>
							</td>
							<td data-label="Complaints">
								<?php echo $d['total']; ?>
							</td>
							<td data-label="Resolved">
								<?php echo $d['resolved']; ?>
							</td>
							<td data-label="Avg. Response Time">
								<?php echo format_hours($d['avg_response']); ?>
							</td>
							<td data-label="Avg. Feedback (out of 5)">
								<?php echo $d['avg_feedback'] !== null ? round($d['avg_feedback'], 1) : '-'; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<h3 class="mb-2">Needs Attention</h3>
		<p>Pending, Under Investigation and Action Taken complaints, oldest first. Overdue ones are marked.</p>
		<div class="table-responsive">
			<table class="table table-striped table-bordered align-middle text-center table-stack">
				<thead>
					<tr>
						<th>Reference No.</th>
						<th>Department</th>
						<th>Category</th>
						<th>Status</th>
						<th>Submitted</th>
						<th>Deadline</th>
						<th>Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($unresolved) == 0): ?>
						<tr>
							<td colspan="7">Nothing needs attention.</td>
						</tr>
					<?php endif; ?>

					<?php foreach ($unresolved as $u): ?>
						<?php $overdue = (!empty($u['deadline']) && $u['deadline'] < $today); ?>
						<tr>
							<td data-label="Reference No.">
								<?php echo htmlspecialchars($u['reference_no']); ?>
							</td>
							<td data-label="Department">
								<?php echo htmlspecialchars($u['department']); ?>
							</td>
							<td data-label="Category">
								<?php echo htmlspecialchars($u['category']); ?>
							</td>
							<td data-label="Status">
								<?php echo htmlspecialchars($u['status']); ?>
							</td>
							<td data-label="Submitted">
								<?php echo date("M d, Y", strtotime($u['date_submitted'])); ?>
							</td>
							<td data-label="Deadline">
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
							<td data-label="Actions">
								<form method="post" action="manage_edit_complaints.php">
									<?php echo csrf_field(); ?>
									<input type="hidden" name="manage_id" value="<?php echo $u['ID']; ?>">
									<button type="submit">Manage</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php require_once "sidebar_end.php"; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>