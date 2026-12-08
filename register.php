<?php
session_start();
require_once "dbconn.php";
require_once "csrf.php";

$message = "";
$wrongcontact = "";
$contactmessage = "";
$wrongpassword = "";
$invalidpassword = false;

$usernameexist = false;
$invalidcontact = false;
$contactexist = false;

$firstname = "";
$lastname = "";
$username = "";
$address = "";
$contact = "";
$email = "";        // [NOTIFICATIONS] added: email for notifications
$emailError = "";   // [NOTIFICATIONS] added

if (isset($_POST['register'])) {
	csrf_check();
	$retryHours = 24;

	$pdo->prepare("DELETE FROM rejected_registrations WHERE rejected_at < (NOW() - INTERVAL $retryHours HOUR)")->execute();

	$firstname = htmlspecialchars($_POST['firstname']);
	$lastname = htmlspecialchars($_POST['lastname']);
	$username = htmlspecialchars($_POST['username']);
	$address = htmlspecialchars($_POST['address']);
	$contact = htmlspecialchars($_POST['contact']);
	$rawPassword = $_POST['password'];
	$password = password_hash($rawPassword, PASSWORD_DEFAULT);
	$status = "user";

	$sql = "SELECT username FROM accounts WHERE username = ?";
	$prep = $pdo->prepare($sql);
	$prep->execute([$username]);
	$rows = $prep->fetch();

	if ($rows) {
		$usernameexist = true;
		$message = "Username already exists. Try a different one.";
		$username = "";
	}

	if (!preg_match('/^[0-9]{11}$/', $contact)) {
		$invalidcontact = true;
		$wrongcontact = "Invalid contact number.";
		$contact = "";
	} else {
		$prep = $pdo->prepare("SELECT ID FROM accounts WHERE contact_number = ?");
		$prep->execute([$contact]);

		if ($prep->fetch()) {
			$contactexist = true;
			$contactmessage = "Contact number is already registered.";
			$contact = "";
		} else {
			$prep = $pdo->prepare("SELECT TIMESTAMPDIFF(MINUTE, NOW(), rejected_at + INTERVAL $retryHours HOUR) FROM rejected_registrations WHERE contact_number = ?");
			$prep->execute([$contact]);
			$minsLeft = $prep->fetchColumn();

			if ($minsLeft !== false) {
				$hoursLeft = max(1, (int) ceil($minsLeft / 60));
				$contactexist = true;
				$contactmessage = "Your last registration with this number wasn't approved. You can try again in about $hoursLeft hour" . ($hoursLeft > 1 ? "s" : "") . ", or visit the barangay hall.";
			}
		}
	}

	// [NOTIFICATIONS] added: the email that receives notifications (required, one account per email)
	$email = trim($_POST['email'] ?? '');
	if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
		$emailError = "Please enter a valid email address.";
	} else {
		$prep = $pdo->prepare("SELECT ID FROM accounts WHERE email = ?");
		$prep->execute([$email]);
		if ($prep->fetch()) {
			$emailError = "This email is already registered.";
		}
	}

	if (strlen($rawPassword) < 8) {
		$invalidpassword = true;
		$wrongpassword = "Password must be at least 8 characters.";
	}

	if (!$usernameexist && !$invalidcontact && !$contactexist && !$invalidpassword && $emailError === '') { // [NOTIFICATIONS] changed: added the email check
		$sql2 = "INSERT INTO accounts(firstname, lastname, username, password, contact_number, address, status, verification_status) VALUES(?,?,?,?,?,?,?,?)";
		$prep2 = $pdo->prepare($sql2);
		$prep2->execute([
			$firstname,
			$lastname,
			$username,
			$password,
			$contact,
			$address,
			$status,
			'pending'
		]);

		// [NOTIFICATIONS] added: save the email on the new account
		$pdo->prepare("UPDATE accounts SET email = ? WHERE ID = ?")->execute([$email, (int) $pdo->lastInsertId()]);
		// [NOTIFICATIONS] added: tell the admins a new registration is waiting for approval
		notify_role($pdo, 'admin', 'registration_new', 'New registration', $firstname . ' ' . $lastname . ' (' . $username . ') registered and is waiting for approval.', 'admin/index.php');
		header("location:index.php?registered=1");
		exit();
	}
}

$contactError = $wrongcontact !== "" ? $wrongcontact : $contactmessage;
?>

<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title></title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="assets/css/barangay.css">
</head>


<body class="bg-secondary-subtle">

	<div class="container min-vh-100 d-flex justify-content-center align-items-center">
		<div class="card show register-card p-4">
			<h1 class="text-center mb-3">Barangay Camp 7: Service Monitoring System</h1>
			<hr>
			<h2 class="text-center mb-4">Register</h2>
			<form method="post">
				<?php echo csrf_field(); ?>
				<div class="row g-3">
					<div class="col-6">
						<label for="firstname" class="form-label">First Name</label>
						<input type="text" class="form-control" id="firstname" name="firstname" value="<?php echo $firstname ?>" placeholder="e.g. Marie" required>
					</div>
					<div class="col-6">
						<label for="lastname" class="form-label">Last Name</label>
						<input type="text" class="form-control" id="lastname" name="lastname" value="<?php echo $lastname ?>" placeholder="e.g. Santos" required>
					</div>

					<div class="col-12 col-md-8">
						<label for="address" class="form-label">Address</label>
						<input type="text" class="form-control" id="address" name="address" placeholder="e.g. Washingan, Kennon Rd." value="<?php echo $address ?>" required>
					</div>
					<div class="col-12 col-md-4">
						<label for="contact" class="form-label">Contact No.</label>
						<input type="text" class="form-control <?php echo $contactError !== '' ? 'is-invalid' : '' ?>" id="contact" name="contact" value="<?php echo $contact ?>" placeholder="e.g. 09776655520" required>
						<?php if ($contactError !== '') { ?>
							<div class="invalid-feedback"><?php echo htmlspecialchars($contactError, ENT_QUOTES, 'UTF-8'); ?></div>
						<?php } ?>
					</div>

					<?php // [NOTIFICATIONS] added: email field ?>
					<div class="col-12">
						<label for="email" class="form-label">Email</label>
						<input type="email" class="form-control <?php echo $emailError !== '' ? 'is-invalid' : '' ?>" id="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. marie.santos@gmail.com" maxlength="255" required>
						<?php if ($emailError !== '') { ?>
							<div class="invalid-feedback"><?php echo htmlspecialchars($emailError, ENT_QUOTES, 'UTF-8'); ?></div>
						<?php } ?>
						<div class="form-text">Updates about your complaints are sent here.</div>
					</div>

					<div class="col-12 col-md-6">
						<label for="username" class="form-label">Username</label>
						<input type="text" class="form-control <?php echo $message !== '' ? 'is-invalid' : '' ?>" id="username" name="username" value="<?php echo $username ?>" placeholder="e.g. marieS" required>
						<?php if ($message !== '') { ?>
							<div class="invalid-feedback"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
						<?php } ?>
					</div>
					<div class="col-12 col-md-6">
						<label for="password" class="form-label">Password</label>
						<input type="password" class="form-control <?php echo $wrongpassword !== '' ? 'is-invalid' : '' ?>" id="password" name="password" minlength="8" autocomplete="new-password" required>
						<?php if ($wrongpassword !== '') { ?>
							<div class="invalid-feedback"><?php echo htmlspecialchars($wrongpassword, ENT_QUOTES, 'UTF-8'); ?></div>
						<?php } ?>
						<div class="form-text">At least 8 characters.</div>
					</div>

					<div class="col-12 d-flex flex-wrap gap-2 mt-4">
						<button type="submit" name="register" class="btn btn-primary">Register</button>
						<a href="index.php" class="btn btn-warning">Cancel</a>
					</div>
				</div>
			</form>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>