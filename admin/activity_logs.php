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

// which section is open
$section = $_GET['section'] ?? 'filed';
if (!in_array($section, ['filed', 'assigned', 'changes'])) {
	$section = 'filed';
}

$roleNames = [
	'barangay_captain'    => 'Captain',
	'secretary'           => 'Secretary',
	'environment_officer' => 'Environment Officer',
	'health_officer'      => 'Health Officer',
];

$rows = [];

if ($section == 'filed') {
	// Section 1: complaints filed by residents, and complaints that were deleted
	$prep = $pdo->prepare("SELECT happened_at, event, reference_no, category, who, reason FROM (
			SELECT c.date_submitted AS happened_at, 'Filed' AS event, c.reference_no, c.category,
				CONCAT(a.firstname, ' ', a.lastname) AS who, NULL AS reason
			FROM complaints c
			JOIN accounts a ON c.acc_id = a.ID

			UNION ALL
			SELECT d.deleted_at, 'Deleted', d.reference_no, d.category,
				CONCAT(u.firstname, ' ', u.lastname), d.reason
			FROM deletion_log d
			LEFT JOIN accounts u ON d.deleted_by = u.ID
		) AS events
		ORDER BY happened_at DESC
		LIMIT 30");
	$prep->execute();
	$rows = $prep->fetchAll();
} elseif ($section == 'assigned') {
	// Section 2: which officer has which complaint (open complaints with nobody on them come first)
	$prep = $pdo->prepare("SELECT c.reference_no, c.category, c.status, c.assigned_to,
			o.firstname AS o_first, o.lastname AS o_last, o.status AS o_role
		FROM complaints c
		LEFT JOIN accounts o ON c.assigned_to = o.ID
		ORDER BY (c.assigned_to IS NULL AND c.status NOT IN ('Resolved', 'Rejected')) DESC, c.date_submitted DESC, c.ID DESC
		LIMIT 30");
	$prep->execute();
	$rows = $prep->fetchAll();
} else {
	// Section 3: what happened to the complaints
	// (an "Updated" line is hidden when it is the same moment as the first response or the resolved time)
	$prep = $pdo->prepare("SELECT happened_at, event, reference_no, who FROM (
			SELECT c.date_responded AS happened_at, 'First response' AS event, c.reference_no,
				CONCAT(o.firstname, ' ', o.lastname) AS who
			FROM complaints c
			LEFT JOIN accounts o ON c.assigned_to = o.ID
			WHERE c.date_responded IS NOT NULL

			UNION ALL
			SELECT c.date_resolved, 'Resolved', c.reference_no,
				CONCAT(o.firstname, ' ', o.lastname)
			FROM complaints c
			LEFT JOIN accounts o ON c.assigned_to = o.ID
			WHERE c.date_resolved IS NOT NULL

			UNION ALL
			SELECT c.last_update, 'Updated', c.reference_no,
				CONCAT(o.firstname, ' ', o.lastname)
			FROM complaints c
			LEFT JOIN accounts o ON c.assigned_to = o.ID
			WHERE c.last_update IS NOT NULL
			AND (c.date_responded IS NULL OR ABS(TIMESTAMPDIFF(SECOND, c.date_responded, c.last_update)) > 60)
			AND (c.date_resolved IS NULL OR ABS(TIMESTAMPDIFF(SECOND, c.date_resolved, c.last_update)) > 60)

			UNION ALL
			SELECT p.date_added, 'Photo or video added', c.reference_no,
				CONCAT(u.firstname, ' ', u.lastname)
			FROM complaint_update_photos p
			JOIN complaints c ON p.complaint_id = c.ID
			JOIN accounts u ON p.acc_id = u.ID
		) AS events
		ORDER BY happened_at DESC
		LIMIT 30");
	$prep->execute();
	$rows = $prep->fetchAll();
}

$statusBadge = [
	'Pending'             => 'bg-warning text-dark',
	'Under Investigation' => 'bg-info text-dark',
	'Action Taken'        => 'bg-primary',
	'Resolved'            => 'bg-success',
	'Rejected'            => 'bg-danger',
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Activity Logs</title>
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
						<li class="nav-item"><a class="nav-link active" href="activity_logs.php">Activity Logs</a></li>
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
	<?php } // [NOTIFICATIONS] added: end of the switched-off navbar ?>

	<div class="container-fluid p-4">
		<h1>Activity Logs</h1>

		<div class="d-flex flex-wrap gap-2 mb-3">
			<a href="activity_logs.php?section=filed" class="btn <?php echo $section == 'filed' ? 'btn-primary' : 'btn-outline-primary'; ?>">Complaints Filed</a>
			<a href="activity_logs.php?section=assigned" class="btn <?php echo $section == 'assigned' ? 'btn-primary' : 'btn-outline-primary'; ?>">Assignments</a>
			<a href="activity_logs.php?section=changes" class="btn <?php echo $section == 'changes' ? 'btn-primary' : 'btn-outline-primary'; ?>">Complaint Changes</a>
		</div>

		<?php if ($section == 'filed') { ?>
			<p class="mb-3">Complaints filed by residents, and complaints that were deleted. Newest first, latest 30.</p>

			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead>
						<tr>
							<th>Date and Time</th>
							<th>What Happened</th>
							<th>Reference No.</th>
							<th>Category</th>
							<th>By</th>
						</tr>
					</thead>
					<tbody>
						<?php if (!$rows) { ?>
							<tr>
								<td colspan="5" class="text-center text-muted py-4">No complaints yet.</td>
							</tr>
						<?php } ?>
						<?php foreach ($rows as $r) { ?>
							<tr>
								<td><?php echo date("M d, Y h:i A", strtotime($r['happened_at'])) ?></td>
								<td><span class="badge <?php echo $r['event'] == 'Deleted' ? 'bg-danger' : 'bg-primary' ?>"><?php echo htmlspecialchars($r['event']) ?></span></td>
								<td><?php echo htmlspecialchars($r['reference_no']) ?></td>
								<td><?php echo htmlspecialchars($r['category']) ?></td>
								<td>
									<?php if ($r['who'] === null) { ?>
										<span class="text-muted">Unknown</span>
									<?php } else { ?>
										<?php echo htmlspecialchars($r['who']) ?>
									<?php } ?>
									<?php if ($r['event'] == 'Deleted') { ?>
										<small class="text-muted">(<?php echo $r['reason'] == 'retention' ? '3-month cleanup' : 'resident' ?>)</small>
									<?php } ?>
								</td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>

		<?php } elseif ($section == 'assigned') { ?>
			<p class="mb-3">Which officer is on each complaint. Open complaints with nobody on them come first. Latest 30.</p>

			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead>
						<tr>
							<th>Reference No.</th>
							<th>Category</th>
							<th>Assigned Officer</th>
							<th>Status</th>
						</tr>
					</thead>
					<tbody>
						<?php if (!$rows) { ?>
							<tr>
								<td colspan="4" class="text-center text-muted py-4">No complaints yet.</td>
							</tr>
						<?php } ?>
						<?php foreach ($rows as $r) { ?>
							<tr>
								<td><?php echo htmlspecialchars($r['reference_no']) ?></td>
								<td><?php echo htmlspecialchars($r['category']) ?></td>
								<td>
									<?php if ($r['assigned_to'] === null) { ?>
										<span class="badge bg-warning text-dark">Not assigned yet</span>
									<?php } else { ?>
										<span class="fw-semibold"><?php echo htmlspecialchars($r['o_first'] . ' ' . $r['o_last']) ?></span>
										<small class="text-muted">(<?php echo htmlspecialchars($roleNames[$r['o_role']] ?? $r['o_role']) ?>)</small>
									<?php } ?>
								</td>
								<td><span class="badge <?php echo $statusBadge[$r['status']] ?? 'bg-secondary' ?>"><?php echo htmlspecialchars($r['status']) ?></span></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>

		<?php } else { ?>
			<p class="mb-3">What happened to the complaints. Newest first, latest 30.</p>

			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead>
						<tr>
							<th>Date and Time</th>
							<th>What Happened</th>
							<th>Reference No.</th>
							<th>Officer</th>
						</tr>
					</thead>
					<tbody>
						<?php if (!$rows) { ?>
							<tr>
								<td colspan="4" class="text-center text-muted py-4">No changes yet.</td>
							</tr>
						<?php } ?>
						<?php foreach ($rows as $r) { ?>
							<tr>
								<td><?php echo date("M d, Y h:i A", strtotime($r['happened_at'])) ?></td>
								<td class="fw-semibold"><?php echo htmlspecialchars($r['event']) ?></td>
								<td><?php echo htmlspecialchars($r['reference_no']) ?></td>
								<td><?php echo $r['who'] === null ? '<span class="text-muted">Not assigned</span>' : htmlspecialchars($r['who']) ?></td>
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