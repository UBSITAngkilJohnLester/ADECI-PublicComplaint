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

if (!isset($_SESSION['ID']) || $account['status'] != 'barangay_captain') {
    session_destroy();
    header("location:../index.php");
    exit();
}

require_once "../check_password.php";

// all complaints (for the counters)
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

// complaints per department
$prep = $pdo->prepare("SELECT department, COUNT(*) AS total FROM complaints GROUP BY department ORDER BY total DESC");
$prep->execute();
$departments = $prep->fetchAll();

// latest 5 complaints
$prep = $pdo->prepare("SELECT * FROM complaints ORDER BY ID DESC LIMIT 5");
$prep->execute();
$latest = $prep->fetchAll();

// feedback: average scores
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
		/* numbers on the right, everything else on the left */
		.dash-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1.5rem; align-items: start; }
		.dash-main { grid-column: 1; grid-row: 1; }
		.dash-panel { grid-column: 2; grid-row: 1; position: sticky; top: 1rem; background: #fff; border: 1px solid var(--line); border-top: 5px solid var(--navy); border-radius: 10px; box-shadow: var(--shadow); padding: 1rem 1.25rem; }
		.dash-item { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: .7rem; padding: .7rem 1rem; border-left: 10px solid var(--navy); border-radius: 6px; background: var(--paper); font-size: 1.15rem; font-weight: 600; color: var(--navy); }
		.dash-item strong { font-family: var(--font-heading); font-size: 2rem; font-weight: 900; line-height: 1.2; }
		/* use the whole screen next to the menu instead of a narrow centered column */
		.page-wrap.wide { max-width: none; margin: 0; }
		.dash-buttons .btn { font-size: 1.45rem; padding: 1.1rem 1rem; }
		.dash-buttons { display: grid; gap: .7rem; margin-top: 1.25rem; padding-top: 1.1rem; border-top: 1px solid var(--line); }
		.dash-item.pending { border-left-color: var(--gold); }
		.dash-item.investigating { border-left-color: var(--sky); }
		.dash-item.action { border-left-color: var(--slate); }
		.dash-item.resolved { border-left-color: var(--green); }
		.dash-item.rejected { border-left-color: var(--red); }
		@media (max-width: 1199px) {
			.dash-layout { display: block; }
			.dash-panel { position: static; margin-bottom: 1.5rem; }
		}
		.stat-row { display: flex; justify-content: space-between; align-items: baseline; padding: .6rem 0; border-bottom: 1px solid var(--line-soft); font-size: 1.15rem; }
		.stat-row:last-of-type { border-bottom: 0; }
		.stat-row strong { font-size: 1.4rem; color: var(--navy); }
	</style>
</head>

<body>
<?php $pageWidth = 'wide'; require_once "sidebar.php"; ?>
	<div class="container-fluid p-4">
		<h1>Dashboard</h1>

		<div class="dash-layout">

		<!-- the numbers: a panel on the right, one big number per line -->
		<aside class="dash-panel">
			<h3 class="mt-0 mb-1">Complaints</h3>
			<div class="dash-item total"><span>Total complaints</span><strong><?php echo $total; ?></strong></div>
			<div class="dash-item pending"><span>Pending</span><strong><?php echo $pending; ?></strong></div>
			<div class="dash-item investigating"><span>Under investigation</span><strong><?php echo $progress; ?></strong></div>
			<div class="dash-item action"><span>Action taken</span><strong><?php echo $actiontaken; ?></strong></div>
			<div class="dash-item resolved"><span>Resolved</span><strong><?php echo $resolved; ?></strong></div>
			<div class="dash-item rejected"><span>Rejected</span><strong><?php echo $rejected; ?></strong></div>
			<div class="dash-buttons">
				<a href="manage_complaints.php" class="btn btn-primary btn-lg">See all complaints</a>
				<a href="admin_feedback.php" class="btn btn-primary btn-lg">See all feedback</a>
			</div>
		</aside>

		<div class="dash-main">

		<!-- 2. two small summaries side by side -->
		<div class="row g-4 mb-4">
			<div class="col-12 col-xxl-6">
				<div class="card p-3 h-100">
					<h3 class="mt-0">Complaints by Department</h3>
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

			<div class="col-12 col-xxl-6">
				<div class="card p-3 h-100">
					<h3 class="mt-0">Citizen Feedback</h3>
					<div class="stat-row"><span>Feedback received</span><strong><?php echo $summary['total']; ?></strong></div>
					<div class="stat-row"><span>Overall rating (out of 5)</span><strong><?php echo $summary['overall'] ?? '-'; ?></strong></div>
					<div class="stat-row"><span>Said it was resolved</span><strong><?php echo $summary['resolved_yes'] ?? 0; ?></strong></div>
					<div class="stat-row"><span>Said it was not resolved</span><strong><?php echo $summary['resolved_no'] ?? 0; ?></strong></div>
				</div>
			</div>
		</div>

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

		<!-- 3. the five newest complaints -->
		<h3 class="mb-3">Latest Complaints</h3>
		<div class="table-responsive">
			<table class="table table-striped table-bordered align-middle text-center">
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
	</div>
<?php require_once "sidebar_end.php"; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>