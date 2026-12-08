<?php
session_start();
require_once "../dbconn.php";
require_once __DIR__ . "/../notifications_lib.php"; // [NOTIFICATIONS] added: loads the bell notification functions (notifications_lib.php)
require_once "../csrf.php";

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

// The complaint ID comes from the link: user_feedback.php?id=5
// The complaint ID arrives once (from the link or from a form).
// Save it in the session, then reload this page with a clean URL.
if (isset($_GET['id'])) {
	$_SESSION['feedback_complaint_id'] = $_GET['id'];
	header("location:user_feedback.php");
	exit();
}
if (isset($_POST['complaint_id']) && !isset($_POST['submit'])) {
	$_SESSION['feedback_complaint_id'] = $_POST['complaint_id'];
	header("location:user_feedback.php");
	exit();
}

// No complaint chosen: go back to the list.
if (!isset($_SESSION['feedback_complaint_id'])) {
	header("location:index.php");
	exit();
}
$complaintId = $_SESSION['feedback_complaint_id'];

// The complaint must belong to the logged-in user.
$select = $pdo->prepare("SELECT ID, reference_no, category FROM complaints WHERE ID = ? AND acc_id = ? AND status = 'Resolved'");
$select->execute([$complaintId, $_SESSION['ID']]);
$complaint = $select->fetch();

if (!$complaint) {
	unset($_SESSION['feedback_complaint_id']);
	header("location:index.php");
	exit();
}

// One feedback per complaint. The only exception: if the last answer was "No"
// and the complaint is Resolved again, the citizen can answer once more.
$check = $pdo->prepare("SELECT ID, resolution_status FROM feedback WHERE complaint_id = ? AND acc_id = ?");
$check->execute([$complaintId, $_SESSION['ID']]);
$existing = $check->fetch();
if ($existing && $existing['resolution_status'] != 'no') {
	unset($_SESSION['feedback_complaint_id']);
	header("location:index.php");
	exit();
}

// Save the feedback when the form is submitted.
if (isset($_POST['submit'])) {
	csrf_check();
	$data = [
		":rating"            => $_POST['satisfaction_rating'],
		":comments"          => trim($_POST['comments']),
		":timeliness"        => $_POST['timeliness'],
		":professionalism"   => $_POST['professionalism'],
		":communication"     => $_POST['communication'],
		":resolution_status" => $_POST['resolution_status']
	];

	if ($existing) {
		// answering again after the complaint was reopened and resolved again
		$prep = $pdo->prepare("UPDATE feedback SET satisfaction_rating = :rating, comments = :comments,
				timeliness = :timeliness, professionalism = :professionalism, communication = :communication,
				resolution_status = :resolution_status, date_submitted = NOW()
				WHERE ID = :id");
		$data[":id"] = $existing['ID'];
	} else {
		$prep = $pdo->prepare("INSERT INTO feedback
				(complaint_id, acc_id, satisfaction_rating, comments, timeliness,
				professionalism, communication, resolution_status, date_submitted)
				VALUES
				(:complaint_id, :acc_id, :rating, :comments, :timeliness,
				:professionalism, :communication, :resolution_status, NOW())");
		$data[":complaint_id"] = $complaintId;
		$data[":acc_id"] = $_SESSION['ID'];
	}
	$prep->execute($data);

	// The citizen says it was NOT resolved: reopen it so the officer works on it again.
	// The department and the captain see it as an alert on their dashboards.
	if ($_POST['resolution_status'] == 'no') {
		$reopen = $pdo->prepare("UPDATE complaints SET status = 'Under Investigation', date_resolved = NULL WHERE ID = :id AND acc_id = :me AND status = 'Resolved'");
		$reopen->execute([":id" => $complaintId, ":me" => $_SESSION['ID']]);
		// [NOTIFICATIONS] added: alert the assigned officer and the captain that it was reopened
		if ($reopen->rowCount() > 0) {
			notify_complaint_reopened($pdo, (int) $complaintId);
		}
	}

	unset($_SESSION['feedback_complaint_id']);
	header("location:index.php");
	exit();
}

// 1 to 5 number rating as radio buttons.
function ratingRadio($name)
{
	$options = [5 => '5 - Excellent', 4 => '4 - Good', 3 => '3 - Neutral', 2 => '2 - Poor', 1 => '1 - Very Poor'];
	foreach ($options as $value => $label) {
		echo "<label><input type='radio' name='$name' value='$value' required> $label</label> ";
	}
}

// Satisfied / Dissatisfied options as radio buttons.
function satisfactionRadio($name)
{
	$options = [
		5 => 'Very Satisfied',
		4 => 'Satisfied',
		3 => 'Neutral',
		2 => 'Dissatisfied',
		1 => 'Very Dissatisfied'
	];
	foreach ($options as $value => $label) {
		echo "<label><input type='radio' name='$name' value='$value' required> $label</label><br>";
	}
}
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
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<body class="page-feedback">
	<?php $active = 'complaints';
	include "side_start.php"; ?>
	<div class="form-wrap">
		<div class="feedback-card">
			<h1>Citizen Feedback</h1>
			<p class="fb-ref">
				<strong>Complaint:</strong>
				<?php echo htmlspecialchars($complaint['reference_no']); ?>
				(<?php echo htmlspecialchars($complaint['category']); ?>)
			</p>
			<form method="post">
				<?php echo csrf_field(); ?>
				<h2>Satisfaction Ratings</h2>
				<div class="feedback-section">
					<p>Overall satisfaction (1 = poor, 5 = excellent):</p>
					<?php ratingRadio('satisfaction_rating'); ?>
				</div>
				<hr>
				<h2>Feedback Comments</h2>
				<div class="feedback-section">
					<textarea name="comments" rows="5"
						placeholder="Share your thoughts about our service..."></textarea>
				</div>
				<hr>
				<h2>Service Evaluation</h2>
				<div class="feedback-section">
					<p>How satisfied are you with the timeliness of the service?</p>
					<?php satisfactionRadio('timeliness'); ?>
				</div>

				<div class="feedback-section">
					<p>How satisfied are you with the professionalism of the staff?</p>
					<?php satisfactionRadio('professionalism'); ?>
				</div>

				<div class="feedback-section">
					<p>How satisfied are you with the communication and updates?</p>
					<?php satisfactionRadio('communication'); ?>
				</div>
				<hr>
				<h2>Complaint Resolution Feedback</h2>
				<div class="feedback-section">
					<p>Was your complaint resolved?</p>

					<label>
						<input type="radio" name="resolution_status" value="yes" required>
						Yes
					</label>

					<label>
						<input type="radio" name="resolution_status" value="no" required>
						No
					</label>
				</div>
				<div class="fb-actions">
					<button type="submit" name="submit" class="act-btn">
						Submit Feedback
					</button>

					<a href="index.php" class="back-btn">Cancel</a>
				</div>
			</form>
		</div>
	</div>
	<?php include "side_end.php"; ?>
</body>

</html>