<?php
	session_start();
	require_once "../dbconn.php";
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

	// Only one feedback per complaint.
	$check = $pdo->prepare("SELECT ID FROM feedback WHERE complaint_id = ? AND acc_id = ?");
	$check->execute([$complaintId, $_SESSION['ID']]);
	if ($check->fetch()) {
		unset($_SESSION['feedback_complaint_id']);
		header("location:index.php");
		exit();
	}

	// Save the feedback when the form is submitted.
	if (isset($_POST['submit'])) {
		csrf_check();
		$insert = "INSERT INTO feedback
			(complaint_id, acc_id, satisfaction_rating, comments, timeliness,
			professionalism, communication, resolution_status, date_submitted)
			VALUES
			(:complaint_id, :acc_id, :rating, :comments, :timeliness,
			:professionalism, :communication, :resolution_status, NOW())";

		$prep = $pdo->prepare($insert);
		$prep->execute([
			":complaint_id"      => $complaintId,
			":acc_id"            => $_SESSION['ID'],
			":rating"            => $_POST['satisfaction_rating'],
			":comments"          => trim($_POST['comments']),
			":timeliness"        => $_POST['timeliness'],
			":professionalism"   => $_POST['professionalism'],
			":communication"     => $_POST['communication'],
			":resolution_status" => $_POST['resolution_status']
			]);

		// The citizen says it was NOT resolved: reopen it so the officer works on it again.
		// The department and the captain see it as an alert on their dashboards.
		if ($_POST['resolution_status'] == 'no') {
			$reopen = $pdo->prepare("UPDATE complaints SET status = 'Under Investigation' WHERE ID = :id AND acc_id = :me AND status = 'Resolved'");
			$reopen->execute([":id" => $complaintId, ":me" => $_SESSION['ID']]);
		}

		unset($_SESSION['feedback_complaint_id']);
		header("location:index.php");
		exit();
	}

	// 1 to 5 number rating as radio buttons.
	function ratingRadio($name) {
		$options = [5 => '5 - Excellent', 4 => '4 - Good', 3 => '3 - Neutral', 2 => '2 - Poor', 1 => '1 - Very Poor'];
		foreach ($options as $value => $label) {
			echo "<label><input type='radio' name='$name' value='$value' required> $label</label> ";
		}
	}

	// Satisfied / Dissatisfied options as radio buttons.
	function satisfactionRadio($name) {
		$options = [5 => 'Very Satisfied', 4 => 'Satisfied', 3 => 'Neutral',
					2 => 'Dissatisfied', 1 => 'Very Dissatisfied'];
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
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<style>
		.form-wrap { max-width: 760px; margin: 0 auto; padding: 0 1rem; }
		.form-wrap form {
			background: #fff;
			border: 1px solid #d9d2c0;
			border-top: 4px solid #0b2a5b;
			border-radius: .6rem;
			padding: 1.25rem 1.5rem;
			box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
		}
		.form-wrap label, .form-wrap p { font-size: 1.15rem; }
		.back-btn {
		display: inline-block;
		vertical-align: middle;
		box-sizing: border-box;
		font-size: 1.1rem;
		font-weight: 700;
		line-height: 1.2;
		padding: .4rem 1.25rem;
		border: 2px solid #0b2a5b;
		border-radius: .4rem;
		background: #fff;
		color: #0b2a5b;
		text-decoration: none;
		margin-left: 1rem;
		}
		.back-btn:hover { background: #0b2a5b; color: #fff; }
	</style>
</head>
<body>
	<div class="form-wrap">
	<h1>Citizen Feedback</h1>
	<p>Complaint: <?php echo htmlspecialchars($complaint['reference_no']); ?>
	   (<?php echo htmlspecialchars($complaint['category']); ?>)</p>

	<form method="post">
		<?php echo csrf_field(); ?>
		<h2>Satisfaction Ratings</h2>
		<p>Overall satisfaction (1 = poor, 5 = excellent):<br>
			<?php ratingRadio('satisfaction_rating'); ?></p>
		<hr>

		<h2>Feedback Comments</h2>
		<p><textarea name="comments" rows="4" cols="50"></textarea></p>
		<hr>

		<h2>Service Evaluation</h2>
		<p>How satisfied are you with the timeliness of the service?<br><?php satisfactionRadio('timeliness'); ?></p>
		<p>How satisfied are you with the professionalism of the staff?<br><?php satisfactionRadio('professionalism'); ?></p>
		<p>How satisfied are you with the communication and updates?<br><?php satisfactionRadio('communication'); ?></p>
		<hr>

		<h2>Complaint Resolution Feedback</h2>
		<p>Was your complaint resolved?<br>
			<label><input type="radio" name="resolution_status" value="yes" required> Yes</label><br>
			<label><input type="radio" name="resolution_status" value="no" required> No</label>
		</p>

		<p><button type="submit" name="submit">Submit Feedback</button>
		   <a href="index.php" class="back-btn">Cancel</a></p>
		<hr>
	</form>
	</div>
</body>
</html>