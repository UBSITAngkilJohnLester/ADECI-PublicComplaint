<?php
session_start();
require_once "dbconn.php";
require_once "csrf.php";

$submitted = false;
$username = "";
$contact = "";
$error = "";

if (isset($_POST['request'])) {
	csrf_check();
	$username = trim($_POST['username'] ?? '');
	$contact = trim($_POST['contact'] ?? '');

	if ($username === '' || $contact === '') {
		$error = "Please fill in both fields.";
	} else {
		// flags the account for the admin if the username and contact number match.
		$prep = $pdo->prepare("UPDATE accounts SET reset_requested = NOW()
			WHERE username = ? AND contact_number = ?
			AND status != 'admin' AND verification_status = 'approved'");
		$prep->execute([$username, $contact]);

		$submitted = true;
	}
}
?>

<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Forgot Password</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="assets/css/barangay.css">
</head>
<style>
	html {
		scrollbar-gutter: stable;
	}
</style>

<body class="bg-secondary-subtle">

	<div class="container min-vh-100 d-flex justify-content-center align-items-center">
		<div class="card show p-4" style="width: 100%; max-width: 450px;">
			<h1 class="text-center mb-3">Barangay Camp 7: Service Monitoring System</h1>
			<hr>
			<h2 class="text-center mb-4">Forgot Password</h2>

			<?php if ($submitted) { ?>
				<div class="alert alert-success" role="alert">
					<strong>Request sent.</strong> If the username and contact number match an account, the barangay has been told.
					Please visit the barangay hall and bring a valid ID, so the staff can confirm it's you and give you a temporary password.
				</div>
				<a href="index.php" class="btn btn-primary w-100">Back to Login</a>
			<?php } else { ?>
				<p class="text-center">Enter your username and the contact number you registered with.</p>

				<?php if ($error !== '') { ?>
					<div class="alert alert-warning" role="alert">
						<?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
					</div>
				<?php } ?>

				<form method="post">
					<?php echo csrf_field(); ?>
					<div class="mb-3">
						<label for="username" class="form-label">Username</label>
						<input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>
					</div>
					<div class="mb-4">
						<label for="contact" class="form-label">Contact No.</label>
						<input type="text" class="form-control" id="contact" name="contact" value="<?php echo htmlspecialchars($contact, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 09776655520" inputmode="numeric" required>
					</div>

					<button type="submit" name="request" class="btn btn-primary w-100">Request Password Reset</button>
					<div class="text-center mt-3">
						<a href="index.php" class="btn btn-warning w-100">Back to Login</a>
					</div>
				</form>
			<?php } ?>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>