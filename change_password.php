<?php
session_start();
require_once "dbconn.php";
require_once "csrf.php";

if (!isset($_SESSION['ID'])) {
    header("location:index.php");
    exit();
}

$redirects = [
    'admin'               => 'admin/index.php',
    'user'                => 'user/index.php',
    'barangay_captain'        => 'head_officer/index.php',
    'environment_officer' => 'environment_officer/index.php',
    'health_officer'      => 'health_officer/index.php',
    'secretary'           => 'secretary/index.php',
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_check();
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($new) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $prep = $pdo->prepare("UPDATE accounts SET password = ?, must_change_password = 0 WHERE ID = ?");
        $prep->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['ID']]);

        $prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
        $prep->execute([$_SESSION['ID']]);
        $status = $prep->fetchColumn();

        header("location:" . ($redirects[$status] ?? 'index.php'));
        exit();
    }
}
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Change Password</title>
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
			<?php if (!empty($message)) { ?>
				<div class="alert alert-warning alert-dismissible fade show" role="alert">
					<?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
			<?php } ?>
			<h1 class="text-center mb-3">Barangay Camp 7: Service Monitoring System</h1>
			<hr>
			<h2 class="text-center mb-2">Change Password</h2>
			<p class="text-center small mb-4">Your password was reset by an administrator. Choose a new one to continue.</p>
			<form method="post" id="pwForm">
				<?php echo csrf_field(); ?>
				<div class="mb-3">
					<label for="new_password" class="form-label">New Password</label>
					<div class="input-group">
						<input type="password" class="form-control" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required>
						<button class="btn btn-secondary toggle-pw" type="button" data-target="new_password">Show</button>
					</div>
					<div class="form-text">At least 8 characters.</div>
				</div>
				<div class="mb-4">
					<label for="confirm_password" class="form-label">Confirm New Password</label>
					<div class="input-group has-validation">
						<input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
						<button class="btn btn-secondary toggle-pw" type="button" data-target="confirm_password">Show</button>
						<div class="invalid-feedback">Passwords do not match.</div>
					</div>
				</div>

				<button type="submit" name="change" class="btn btn-primary w-100">Save New Password</button>
			</form>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
	<script>
		document.querySelectorAll('.toggle-pw').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var input = document.getElementById(btn.dataset.target);
				var show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				btn.textContent = show ? 'Hide' : 'Show';
			});
		});

		var pw = document.getElementById('new_password');
		var confirmPw = document.getElementById('confirm_password');

		document.getElementById('pwForm').addEventListener('submit', function(e) {
			if (pw.value !== confirmPw.value) {
				e.preventDefault();
				confirmPw.classList.add('is-invalid');
			}
		});
		confirmPw.addEventListener('input', function() {
			confirmPw.classList.remove('is-invalid');
		});
	</script>
</body>

</html>
