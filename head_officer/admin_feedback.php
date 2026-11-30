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

$prep = $pdo->prepare("SELECT COUNT(*) AS total,
		ROUND(AVG(satisfaction_rating), 1) AS overall,
		ROUND(AVG(timeliness), 1) AS timeliness,
		ROUND(AVG(professionalism), 1) AS professionalism,
		ROUND(AVG(communication), 1) AS communication,
		SUM(resolution_status = 'yes') AS resolved_yes,
		SUM(resolution_status = 'no') AS resolved_no
	FROM feedback");
$prep->execute();
$summary = $prep->fetch();


$prep = $pdo->prepare("SELECT feedback.*, complaints.reference_no, complaints.department,
		complaints.category, accounts.username
	FROM feedback
	LEFT JOIN complaints ON feedback.complaint_id = complaints.ID
	LEFT JOIN accounts ON feedback.acc_id = accounts.ID
	ORDER BY feedback.ID DESC");
$prep->execute();
$feedbacks = $prep->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Citizen Feedback</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
</head>
<body>
	<nav class="navbar bg-secondary-subtle sticky-top p-1">
		<div class="container-fluid d-flex justify-content-start gap-4">
			<a href="index.php" class="nav-item nav-link">Dashboard</a>
			<a href="manage_complaints.php" class="nav-item nav-link">Manage</a>
			<a href="admin_feedback.php" class="nav-item nav-link">Feedback</a>
			<a href="reports.php" class="nav-item nav-link">Reports</a>
			<a href="admin_announcement.php" class="nav-item nav-link">Announcement</a>
			<a href="acc.php" class="nav-item nav-link">Account</a>
			<a href="logout.php" class="nav-item nav-link ms-auto">Logout</a>
		</div>
	</nav>
	<div class="container-fluid p-4">

		<h1>Citizen Feedback</h1>

		<div class="card p-3 mb-4">
			<h3 class="mt-0">Average Scores (out of 5)</h3>
			<div class="stat-row"><span>Feedback received</span><strong><?php echo $summary['total']; ?></strong></div>
			<div class="stat-row"><span>Overall</span><strong><?php echo $summary['overall'] ?? '-'; ?></strong></div>
			<div class="stat-row"><span>Timeliness</span><strong><?php echo $summary['timeliness'] ?? '-'; ?></strong></div>
			<div class="stat-row"><span>Professionalism</span><strong><?php echo $summary['professionalism'] ?? '-'; ?></strong></div>
			<div class="stat-row"><span>Communication</span><strong><?php echo $summary['communication'] ?? '-'; ?></strong></div>
			<div class="stat-row"><span>Said it was resolved</span><strong><?php echo $summary['resolved_yes'] ?? 0; ?></strong></div>
			<div class="stat-row"><span>Said it was not resolved</span><strong><?php echo $summary['resolved_no'] ?? 0; ?></strong></div>
		</div>

		<h3 class="mb-3">All Feedback</h3>
		<?php if (count($feedbacks) == 0): ?>
			<p>No feedback yet.</p>
		<?php endif; ?>

		<?php foreach ($feedbacks as $f): ?>
			<div class="c-card">
				<div class="c-card-head">
					<h4><?php echo htmlspecialchars($f['category']); ?></h4>
					<span class="fs-4 fw-bold"><?php echo $f['satisfaction_rating']; ?>/5</span>
				</div>
				<p class="meta mb-2"><?php echo htmlspecialchars($f['department']); ?></p>

				<p class="meta">
					<strong>Timeliness:</strong> <?php echo $f['timeliness']; ?>/5
					&nbsp;&nbsp;<strong>Professionalism:</strong> <?php echo $f['professionalism']; ?>/5
					&nbsp;&nbsp;<strong>Communication:</strong> <?php echo $f['communication']; ?>/5
				</p>
				<p class="meta"><strong>Was it resolved?</strong> <?php echo ucfirst($f['resolution_status']); ?></p>
				<?php if (trim($f['comments']) != ''): ?>
					<p class="meta"><strong>Comments:</strong> <?php echo htmlspecialchars($f['comments']); ?></p>
				<?php endif; ?>
				<p class="meta small">Sent by <?php echo htmlspecialchars($f['username']); ?> on <?php echo date("M d, Y", strtotime($f['date_submitted'])); ?> &nbsp;|&nbsp; Reference No.: <?php echo htmlspecialchars($f['reference_no']); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
<?php require_once "sidebar_end.php"; ?>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>