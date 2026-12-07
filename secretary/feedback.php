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

// check user is logged in and with the right credentials
if (!$account || $account['status'] != 'secretary') {
    session_destroy();
    header("location:../index.php");
    exit();
}

require_once "../check_password.php";

$department = "Katarungang Pambarangay";

// average scores (only feedback on this department's complaints)
$prep = $pdo->prepare("SELECT COUNT(*) AS total,
		ROUND(AVG(feedback.satisfaction_rating), 1) AS overall,
		ROUND(AVG(feedback.timeliness), 1) AS timeliness,
		ROUND(AVG(feedback.professionalism), 1) AS professionalism,
		ROUND(AVG(feedback.communication), 1) AS communication,
		SUM(feedback.resolution_status = 'yes') AS resolved_yes,
		SUM(feedback.resolution_status = 'no') AS resolved_no
	FROM feedback
	JOIN complaints ON feedback.complaint_id = complaints.ID
	WHERE complaints.department = :department");
$prep->execute([":department" => $department]);
$summary = $prep->fetch();

// all feedback of this department
$prep = $pdo->prepare("SELECT feedback.*, complaints.reference_no, complaints.department,
		complaints.category, accounts.username
	FROM feedback
	JOIN complaints ON feedback.complaint_id = complaints.ID
	LEFT JOIN accounts ON feedback.acc_id = accounts.ID
	WHERE complaints.department = :department
	ORDER BY feedback.ID DESC");
$prep->execute([":department" => $department]);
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
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/officer.css">
    <link rel="stylesheet" href="../assets/css/user.css">
</head>
<body>
    <?php $pageWidth = 'wide';
    require_once "sidebar.php"; ?>

    <div class="container-fluid p-4 feedback-page">

        <div>
            <h1  class="feedback-header">Citizen Feedback</h1>
        </div>

        <!-- FEEDBACK OVERVIEW -->
        <div class="card p-3 mb-4 feedback-overview">
            <h3>Feedback Overview</h3>
            <p class="text-muted mb-3">Average scores out of 5</p>

            <div class="feedback-stats">

                <div class="feedback-stat">
                    <span>Feedback Received</span>
                    <strong><?php echo $summary['total']; ?></strong>
                </div>

                <div class="feedback-stat">
                    <span>Overall Rating</span>
                    <strong><?php echo $summary['overall'] ?? '-'; ?><small>/5</small></strong>
                </div>

                <div class="feedback-stat">
                    <span>Timeliness</span>
                    <strong><?php echo $summary['timeliness'] ?? '-'; ?><small>/5</small></strong>
                </div>

                <div class="feedback-stat">
                    <span>Professionalism</span>
                    <strong><?php echo $summary['professionalism'] ?? '-'; ?><small>/5</small></strong>
                </div>

                <div class="feedback-stat">
                    <span>Communication</span>
                    <strong><?php echo $summary['communication'] ?? '-'; ?><small>/5</small></strong>
                </div>

                <div class="feedback-stat resolved">
                    <span>Said it was resolved</span>
                    <strong><?php echo $summary['resolved_yes'] ?? 0; ?></strong>
                </div>

                <div class="feedback-stat unresolved">
                    <span>Said it was not resolved</span>
                    <strong><?php echo $summary['resolved_no'] ?? 0; ?></strong>
                </div>

            </div>
        </div>

        <!-- ALL FEEDBACK -->
        <div class="feedback-list-header">
            <h3>All Feedback</h3>
            <span><?php echo count($feedbacks); ?> entr<?php echo count($feedbacks) == 1 ? 'y' : 'ies'; ?></span>
        </div>

        <?php if (count($feedbacks) == 0): ?>
            <div class="card p-4 text-center">
                <p class="text-muted mb-0">No feedback yet.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($feedbacks as $f): ?>
            <div class="c-card feedback-card">

                <div class="feedback-card-head">
                    <div>
                        <h4><?php echo htmlspecialchars($f['category']); ?></h4>
                        <p class="meta mb-0">
                            <?php echo htmlspecialchars($f['department']); ?>
                        </p>
                    </div>

                    <div class="feedback-rating">
                        <strong><?php echo $f['satisfaction_rating']; ?></strong>
                        <span>/5 Overall</span>
                    </div>
                </div>

                <div class="feedback-details">

                    <div class="feedback-score">
                        <span>Timeliness</span>
                        <strong><?php echo $f['timeliness']; ?>/5</strong>
                    </div>

                    <div class="feedback-score">
                        <span>Professionalism</span>
                        <strong><?php echo $f['professionalism']; ?>/5</strong>
                    </div>

                    <div class="feedback-score">
                        <span>Communication</span>
                        <strong><?php echo $f['communication']; ?>/5</strong>
                    </div>

                </div>

                <div class="feedback-resolution">
                    <strong>Was it resolved?</strong>

                    <?php if ($f['resolution_status'] == 'yes'): ?>
                        <span class="badge bg-success">Yes</span>
                    <?php else: ?>
                        <span class="badge bg-danger">No</span>
                    <?php endif; ?>
                </div>

                <?php if (trim($f['comments']) != ''): ?>
                    <div class="feedback-comments">
                        <strong>Resident Comments</strong>
                        <p><?php echo htmlspecialchars($f['comments']); ?></p>
                    </div>
                <?php endif; ?>

                <div class="feedback-footer">
                    <span>
                        Sent by <strong><?php echo htmlspecialchars($f['username']); ?></strong>
                        on <?php echo date("M d, Y", strtotime($f['date_submitted'])); ?>
                    </span>

                    <span>
                        Reference No.: <?php echo htmlspecialchars($f['reference_no']); ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php require_once "sidebar_end.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>
</body>
</html>