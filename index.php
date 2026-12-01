<?php
session_start();
require_once "dbconn.php";
require_once "csrf.php";

$registered = isset($_GET['registered']);
$statusError = "";
$lockError = "";
$username = "";
$usernameError = "";
$passwordError = "";
$roleError = "";

$maxAttempts = 5;
$lockMinutes = 15;

if (isset($_POST['login'])) {
	csrf_check();
	$username = $_POST['username'];
	$password = $_POST['password'];

	// lock_left = seconds until the lock ends (NULL or negative when not locked)
	$sql = "SELECT *, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS lock_left FROM accounts WHERE username = ?";
	$prep = $pdo->prepare($sql);
	$prep->execute([$username]);
	$user = $prep->fetch();

	$redirects = [
		'admin'               => 'admin/index.php',
		'user'                => 'user/index.php',
		'barangay_captain'    => 'head_officer/index.php',
		'environment_officer' => 'environment_officer/index.php',
		'health_officer'      => 'health_officer/index.php',
		'secretary'           => 'secretary/index.php',
	];

	if (!$user) {
		$usernameError = "Username not found.";
	} elseif ((int) $user['lock_left'] > 0) {
		// locked: even the right password is refused until the time is up
		$minutes = (int) ceil($user['lock_left'] / 60);
		$lockError = "Too many wrong passwords. Please try again in $minutes minute" . ($minutes > 1 ? "s" : "") . ".";
	} elseif (!password_verify($password, $user['password'])) {
		$attempts = (int) $user['failed_attempts'] + 1;

		if ($attempts >= $maxAttempts) {
			// lock the account and start the count again for after the lock
			$prep = $pdo->prepare("UPDATE accounts SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL $lockMinutes MINUTE) WHERE ID = ?");
			$prep->execute([$user['ID']]);
			$lockError = "Too many wrong passwords. This account is locked for $lockMinutes minutes.";
		} else {
			$prep = $pdo->prepare("UPDATE accounts SET failed_attempts = ? WHERE ID = ?");
			$prep->execute([$attempts, $user['ID']]);
			$left = $maxAttempts - $attempts;
			$passwordError = "Incorrect password. $left attempt" . ($left > 1 ? "s" : "") . " left.";
		}
	} else {
		if ((int) $user['failed_attempts'] > 0 || $user['locked_until'] !== null) {
			$prep = $pdo->prepare("UPDATE accounts SET failed_attempts = 0, locked_until = NULL WHERE ID = ?");
			$prep->execute([$user['ID']]);
		}

		if (!isset($redirects[$user['status']])) {
			$roleError = "Your account role is not recognized. Please contact the administrator.";
		} elseif ($user['verification_status'] === 'pending') {
			$statusError = "Your registration is still waiting for approval from the barangay. Please try again later.";
		} elseif ($user['verification_status'] === 'rejected') {
			$statusError = "Your registration was not approved. Please visit the barangay hall for help.";
		} else {
			session_regenerate_id(true);
			unset($_SESSION['csrf']);
			$_SESSION['USERNAME']  = $user['username'];
			$_SESSION['FIRSTNAME'] = $user['firstname'];
			$_SESSION['ID']        = $user['ID'];

			if ($user['must_change_password']) {
				header("location:change_password.php");
				exit();
			}

			header("location:" . $redirects[$user['status']]);
			exit();
		}
	}
}
?>

<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Barangay Camp 7: Service Monitoring System</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="assets/css/barangay.css">
</head>
<style>
	html {
		scrollbar-gutter: stable;
	}

	.invalid-feedback {
		font-weight: 600;
		font-size: .9rem;
	}
</style>

<body class="bg-secondary-subtle">
	<div class="container min-vh-100 d-flex justify-content-center align-items-center">
		<div class="card show p-4" style="width: 100%; max-width: 450px;">
			<?php if ($lockError !== '') { ?>
				<div class="alert alert-danger" role="alert">
					<?php echo htmlspecialchars($lockError, ENT_QUOTES, 'UTF-8'); ?>
				</div>
			<?php } ?>
			<?php if ($roleError !== '') { ?>
				<div class="alert alert-warning" role="alert">
					<?php echo htmlspecialchars($roleError, ENT_QUOTES, 'UTF-8'); ?>
				</div>
			<?php } ?>
			<?php if ($registered) { ?>
				<div class="alert alert-success" role="alert">
					Registration submitted! You can log in once the barangay confirms you're a resident.
				</div>
			<?php } ?>
			<?php if ($statusError !== '') { ?>
				<div class="alert alert-warning" role="alert">
					<?php echo htmlspecialchars($statusError, ENT_QUOTES, 'UTF-8'); ?>
				</div>
			<?php } ?>
			<h1 class="text-center mb-3">Barangay Camp 7: Service Monitoring System</h1>
			<hr>
			<h2 class="text-center mb-4">Login</h2>
			<form method="post">
				<?php echo csrf_field(); ?>
				<div class="mb-3">
					<label for="username" class="form-label">Username</label>
					<input type="text" class="form-control <?php echo $usernameError !== '' ? 'is-invalid' : '' ?>" id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" <?php echo $usernameError !== '' ? 'autofocus' : '' ?> required>
					<?php if ($usernameError !== '') { ?>
						<div class="invalid-feedback"><?php echo htmlspecialchars($usernameError, ENT_QUOTES, 'UTF-8'); ?></div>
					<?php } ?>
				</div>
				<div class="mb-3">
					<label for="password" class="form-label">Password</label>
					<div class="input-group has-validation">
						<input type="password" class="form-control <?php echo $passwordError !== '' ? 'is-invalid' : '' ?>" id="password" name="password" <?php echo $passwordError !== '' ? 'autofocus' : '' ?> required>
						<button class="btn btn-primary" type="button" id="togglePassword">Show</button>
						<?php if ($passwordError !== '') { ?>
							<div class="invalid-feedback"><?php echo htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8'); ?></div>
						<?php } ?>
					</div>
					<div class="text-end mt-1"><a href="forgot_password.php">Forgot password?</a></div>
				</div>
				<button type="submit" name="login" class="btn btn-primary w-100">Login</button>

				<div class="text-center mt-3">
					<a href="register.php" class="btn btn-warning w-100">Register</a>
				</div>
			</form>
		</div>
	</div>

	<script>
		document.getElementById('togglePassword').addEventListener('click', function() {
			var input = document.getElementById('password');
			var show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			this.textContent = show ? 'Hide' : 'Show';
		});
	</script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>