<?php
session_start();
require_once "../dbconn.php";
require_once "../cleanup.php";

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
deleteOldComplaints($pdo);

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

// all complaints (for the counters)
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
$prep = $pdo->prepare("SELECT * FROM complaints");
$prep->execute();
$row = $prep->fetchAll();

$total = count($row);
$pending = 0;
$progress = 0;
$actiontaken = 0;
$resolved = 0;
$rejected = 0;

foreach ($row as $r) {
	if ($r['status'] == "Pending") {
		$pending++;
	}
	if ($r['status'] == "Under Investigation") {
		$progress++;
	}
	if ($r['status'] == "Action Taken") {
		$actiontaken++;
	}
	if ($r['status'] == "Resolved") {
		$resolved++;
	}
	if ($r['status'] == "Rejected") {
		$rejected++;
	}
}

$prep = $pdo->prepare("SELECT department, COUNT(*) AS total FROM complaints GROUP BY department ORDER BY total DESC");
$prep->execute();
$departments = $prep->fetchAll();

<<<<<<< HEAD
$prep = $pdo->prepare("SELECT complaints.*, accounts.username
		FROM complaints
		JOIN accounts ON complaints.acc_id = accounts.ID
		ORDER BY complaints.ID DESC LIMIT 10");
=======
// latest 5 complaints
$prep = $pdo->prepare("SELECT * FROM complaints ORDER BY ID DESC LIMIT 5");
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
$prep->execute();
$latest = $prep->fetchAll();

$prep = $pdo->prepare("SELECT COUNT(*) AS total,
			ROUND(AVG(satisfaction_rating), 1) AS overall,
			SUM(resolution_status = 'yes') AS resolved_yes,
			SUM(resolution_status = 'no') AS resolved_no
		FROM feedback");
$prep->execute();
$summary = $prep->fetch();

// complaints nobody claimed for too long (open ones only)
$prep = $pdo->prepare("SELECT reference_no, department, category,
		TIMESTAMPDIFF(HOUR, date_submitted, NOW()) AS wait_hours
		FROM complaints
		WHERE assigned_to IS NULL AND status NOT IN ('Resolved', 'Rejected')
		AND TIMESTAMPDIFF(HOUR, date_submitted, NOW()) >= " . (int) UNCLAIMED_ALERT_HOURS . "
		ORDER BY date_submitted ASC");
$prep->execute();
$needsAttention = $prep->fetchAll();

// complaints the citizen says were NOT really resolved (reopened, still open)
$prep = $pdo->prepare("SELECT complaints.reference_no, complaints.department, complaints.category, feedback.date_submitted
		FROM feedback
		JOIN complaints ON feedback.complaint_id = complaints.ID
		WHERE feedback.resolution_status = 'no'
		AND complaints.status NOT IN ('Resolved', 'Rejected')
		ORDER BY feedback.date_submitted DESC");
$prep->execute();
$notResolved = $prep->fetchAll();
$badge = [
	'Pending' => 'bg-warning',
	'Under Investigation' => 'bg-info',
	'Action Taken' => 'bg-primary',
	'Resolved' => 'bg-success',
	'Rejected' => 'bg-danger'
];

// rows of the Complaints card (label, number, colored edge)
$rows = [
	['Total complaints', $total, 'var(--navy, #0b2a5b)'],
	['Pending', $pending, 'var(--gold, #f1b600)'],
	['Under investigation', $progress, 'var(--sky, #8ec9e6)'],
	['Action taken', $actiontaken, 'var(--slate, #5b6b82)'],
	['Resolved', $resolved, 'var(--green, #2e7d4f)'],
	['Rejected', $rejected, 'var(--red, #b3261e)']
];
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Dashboard</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
	<style>
		/* use the whole width of the screen (the shared .wide class stops at 1200px) */
		.page-wrap.wide { max-width: none; }

		/* 3 columns: Complaints summary (left) | Feedback + Latest complaints | Departments (right) */
		.dash-grid { display: grid; grid-template-columns: 400px minmax(0, 1fr) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
		.dash-side { grid-column: 1; grid-row: 1; }
		.dash-mid { grid-column: 2; grid-row: 1; }
		.dash-cat { grid-column: 3; grid-row: 1; }
		.dash-cat, .dash-mid { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
		.dash-grid .card { margin-bottom: 0; }

		/* one row per status: label on the left, number on the right, colored edge */
		.side-stat {
			display: flex; justify-content: space-between; align-items: center; gap: 1rem;
			padding: .6rem 1rem; margin-bottom: .6rem;
			background: #f8f6f0; border-left: 6px solid var(--navy);
			border-radius: 8px;
		}
		.side-stat span { font-size: 1.15rem; font-weight: 600; color: var(--navy); }
		.side-stat strong { font-size: 1.9rem; line-height: 1; color: var(--navy); }
		.side-buttons { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--line); }
		.side-buttons .btn { display: flex; width: fit-content; margin-bottom: .7rem; }

		.stat-row { display: flex; justify-content: space-between; align-items: baseline; padding: .6rem 0; border-bottom: 1px solid var(--line-soft); font-size: 1.15rem; }
		.stat-row:last-of-type { border-bottom: 0; }
		.stat-row strong { font-size: 1.4rem; color: var(--navy); }

		@media (max-width: 1500px) {
			.dash-grid { grid-template-columns: 380px minmax(0, 1fr); }
			.dash-side { grid-column: 1; grid-row: 1 / span 2; }
			.dash-mid { grid-column: 2; grid-row: 1; }
			.dash-cat { grid-column: 2; grid-row: 2; }
		}
		@media (max-width: 1100px) {
			.dash-grid { grid-template-columns: minmax(0, 1fr); }
			.dash-side, .dash-mid, .dash-cat { grid-column: 1; grid-row: auto; }
		}
	</style>
</head>

<body>
<?php $pageWidth = 'wide'; require_once "sidebar.php"; ?>
	<div class="container-fluid p-4">
		<h1>Dashboard</h1>

		<?php if (count($notResolved) > 0): ?>
			<div class="alert alert-danger mb-4">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<strong>Citizen says not resolved: <?php echo count($notResolved); ?> complaint<?php echo count($notResolved) > 1 ? 's were' : ' was'; ?> reopened</strong>
					<a href="manage_complaints.php" class="btn btn-danger btn-sm">Go to Manage</a>
				</div>
				<table class="table table-sm table-bordered bg-white mb-0">
					<tr>
						<th>Reference No.</th>
						<th>Department</th>
						<th>Category</th>
						<th>Reported</th>
					</tr>
					<?php foreach ($notResolved as $n): ?>
						<tr>
							<td><?php echo htmlspecialchars($n['reference_no']); ?></td>
							<td><?php echo htmlspecialchars($n['department']); ?></td>
							<td><?php echo htmlspecialchars($n['category']); ?></td>
							<td><?php echo date("M d, Y", strtotime($n['date_submitted'])); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
		<?php endif; ?>

		<?php if (count($needsAttention) > 0): ?>
			<div class="alert alert-danger mb-4">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<strong>Needs attention: <?php echo count($needsAttention); ?> complaint<?php echo count($needsAttention) > 1 ? 's' : ''; ?> unclaimed for <?php echo (int) UNCLAIMED_ALERT_HOURS; ?>+ hours</strong>
					<a href="manage_complaints.php" class="btn btn-danger btn-sm">Go to Manage</a>
				</div>
				<table class="table table-sm table-bordered bg-white mb-0">
					<tr>
						<th>Reference No.</th>
						<th>Department</th>
						<th>Category</th>
						<th>Waiting</th>
					</tr>
					<?php foreach ($needsAttention as $n): ?>
						<tr>
							<td><?php echo htmlspecialchars($n['reference_no']); ?></td>
							<td><?php echo htmlspecialchars($n['department']); ?></td>
							<td><?php echo htmlspecialchars($n['category']); ?></td>
							<td><?php echo floor($n['wait_hours'] / 24); ?> day(s)</td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
		<?php endif; ?>

		<div class="dash-grid">

			<div class="card p-3 dash-side">
				<h3 class="mt-0">Complaints</h3>
				<?php foreach ($rows as $r): ?>
					<div class="side-stat" style="border-left-color: <?php echo $r[2]; ?>;">
						<span><?php echo $r[0]; ?></span>
						<strong><?php echo $r[1]; ?></strong>
					</div>
				<?php endforeach; ?>
				<div class="side-buttons">
					<a href="manage_complaints.php" class="btn btn-primary btn-lg">See all complaints</a>
					<a href="admin_feedback.php" class="btn btn-primary btn-lg">See all feedback</a>
				</div>
			</div>

			<div class="dash-mid">
				<div class="card p-3">
					<h3 class="mt-0">Citizen Feedback</h3>
					<div class="stat-row"><span>Feedback received</span><strong><?php echo $summary['total']; ?></strong></div>
					<div class="stat-row"><span>Overall rating (out of 5)</span><strong><?php echo $summary['overall'] ?? '-'; ?></strong></div>
					<div class="stat-row"><span>Said it was resolved</span><strong><?php echo $summary['resolved_yes'] ?? 0; ?></strong></div>
					<div class="stat-row"><span>Said it was not resolved</span><strong><?php echo $summary['resolved_no'] ?? 0; ?></strong></div>
				</div>

				<div class="card p-3">
					<h3 class="mt-0">Latest Complaints</h3>
					<div class="table-responsive">
						<table class="table table-striped table-bordered align-middle text-center mb-0">
							<tr>
								<th>Reference No.</th>
								<th>Department</th>
								<th>Category</th>
								<th>Status</th>
								<th>Date</th>
							</tr>
							<?php if (count($latest) == 0): ?>
								<tr>
									<td colspan="5">No complaints yet.</td>
								</tr>
							<?php endif; ?>
							<?php foreach ($latest as $l): ?>
								<tr>
									<td><?php echo htmlspecialchars($l['reference_no']); ?></td>
									<td><?php echo htmlspecialchars($l['department']); ?></td>
									<td><?php echo htmlspecialchars($l['category']); ?></td>
									<td><span class="badge fs-6 <?php echo $badge[$l['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
									<td><?php echo date("M d, Y", strtotime($l['date_submitted'])); ?></td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>
				</div>
			</div>

			<div class="dash-cat">
				<div class="card p-3">
					<h3 class="mt-0">Complaints by Department</h3>
					<div class="table-responsive">
						<table class="table table-striped table-bordered text-center mb-0">
							<tr>
								<th>Department</th>
								<th>Complaints</th>
							</tr>
							<?php if (count($departments) == 0): ?>
								<tr>
									<td colspan="2">No complaints yet.</td>
								</tr>
							<?php endif; ?>
							<?php foreach ($departments as $d): ?>
								<tr>
									<td><?php echo htmlspecialchars($d['department']); ?></td>
									<td><?php echo $d['total']; ?></td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>
				</div>
			</div>

		</div>
	</div>
<?php require_once "sidebar_end.php"; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>