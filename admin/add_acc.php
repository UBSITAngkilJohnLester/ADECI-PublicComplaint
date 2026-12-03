<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
	session_destroy();
	header("location:../index.php");
	exit();
}

$allowedRoles = [
	'barangay_captain'        => 'Barangay Captain',
	'secretary'           => 'Barangay Secretary',
	'health_officer'      => 'Kagawad (Health and Sanitation)',
	'environment_officer' => 'Kagawad (Environment)',
];

$prep = $pdo->prepare("SELECT 1 FROM accounts WHERE status = 'barangay_captain' LIMIT 1");
$prep->execute();
$captainExists = (bool) $prep->fetchColumn();

$message = "";
$wrongcontact = "";
$contactmessage = "";
$wrongstatus = "";

$usernameexist = false;
$invalidcontact = false;
$contactexist = false;
$invalidstatus = false;

$firstname = "";
$lastname = "";
$username = "";
$address = "";
$contact = "";
$status = "";

if (isset($_POST['register'])) {
	csrf_check();
	$firstname = $_POST['firstname'];
	$lastname = $_POST['lastname'];
	$username = $_POST['username'];
	$address = $_POST['address'];
	$contact = $_POST['contact'];
	$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
	$status = $_POST['status'] ?? '';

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
		}
	}

	if (!array_key_exists($status, $allowedRoles)) {
		$invalidstatus = true;
		$wrongstatus = "Please choose a valid status.";
		$status = "";
	} elseif ($status === 'barangay_captain' && $captainExists) {
		$invalidstatus = true;
		$wrongstatus = "A Barangay Captain account already exists. Edit that account instead of creating a new one.";
		$status = "";
	}

	if (!$usernameexist && !$invalidcontact && !$contactexist && !$invalidstatus) {
		$sql2 = "INSERT INTO accounts(firstname, lastname, username, password, contact_number, address, status) VALUES(?,?,?,?,?,?,?)";
		$prep2 = $pdo->prepare($sql2);
		$prep2->execute([
			$firstname,
			$lastname,
			$username,
			$password,
			$contact,
			$address,
			$status
		]);

		header("location:manage_accounts.php");
		exit();
	}
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Create Account</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>
<<<<<<< HEAD
    <div class="container min-vh-100 d-flex justify-content-center align-items-center">
        <div class="card show p-4" style="width: 100%; max-width: 450px;">
            <?php if (!empty($message)) { ?>
                <div class="alert alert-<?php echo $message; ?> alert-dismissible fade show alert-warning" role="alert">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php }
            if (!empty($wrongcontact)) { ?>
                <div class="alert alert-<?php echo $wrongcontact; ?> alert-dismissible fade show alert-warning" role="alert">
                    <?php echo htmlspecialchars($wrongcontact, ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php } ?>
            <h1 class="text-center mb-3">Barangay Camp 7: Service Monitoring System</h1>
            <hr>
            <h2 class="text-center mb-4">Create Account</h2>
            <form method="post">
                <div class="row">
                    <div class="col">
                        <div class="mb-3">
                            <label for="firstname" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstname" name="firstname" value="<?php echo $firstname ?>" placeholder="eg. Marie" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="mb-3">
                            <label for="lastname" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastname" name="lastname" value="<?php echo $lastname ?>" placeholder="e.g. Santos" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" name="status" id="status" required>
                                <option value="" selected disabled>Status</option>
                                <option value="barangay_captain">Barangay Captain</option>
                                <option value="secretary">Barangay Secretary</option>
                                <option value="health_officer">Kagawad (Health and Sanitation)</option>
                                <option value="environment_officer">Kagawad (Environment)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address" placeholder="e.g. Camp 7 Washingan" value="<?php echo $address ?>" required>
                    </div>
                </div>
                <div>
                    <div class="mb-3">
                        <label for="contact" class="form-label">Contact No.</label>
                        <input type="text" class="form-control" id="contact" name="contact" value="<?php echo $contact ?>" placeholder="e.g. 09776655520" required>
                    </div>
                </div>
                <div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?php echo $username ?>" placeholder="e.g. marieS" required>
                    </div>
                </div>
                <div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>
=======
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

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
						<li class="nav-item"><a class="nav-link active" href="manage_accounts.php">Manage Accounts</a></li>
						<li class="nav-item"><a class="nav-link" href="pending_accounts.php">Approvals</a></li>
						<li class="nav-item"><a class="nav-link" href="retention.php">Complaint Deletion</a></li>
						<li class="nav-item ms-md-auto"><a class="nav-link ms-auto" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>

	<div class="container-fluid p-4">
		<h1>Create Account</h1>

		<?php
		$alerts = [$message, $wrongcontact, $contactmessage, $wrongstatus];
		foreach ($alerts as $alertText) {
			if (!empty($alertText)) { ?>
				<div class="alert alert-warning alert-dismissible fade show" role="alert">
					<?php echo htmlspecialchars($alertText, ENT_QUOTES, 'UTF-8'); ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
		<?php }
		} ?>

		<div class="card p-4">
			<form method="post">
				<?php echo csrf_field(); ?>
				<div class="row g-3">
					<div class="col-12 col-md-6 col-xl-4">
						<label for="firstname" class="form-label">First Name</label>
						<input type="text" class="form-control" id="firstname" name="firstname" value="<?php echo htmlspecialchars($firstname, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Marie" required>
					</div>
					<div class="col-12 col-md-6 col-xl-4">
						<label for="lastname" class="form-label">Last Name</label>
						<input type="text" class="form-control" id="lastname" name="lastname" value="<?php echo htmlspecialchars($lastname, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Santos" required>
					</div>
					<div class="col-12 col-xl-4">
						<label for="status" class="form-label">Status</label>
						<select class="form-select" name="status" id="status" required>
							<option value="" disabled <?php echo $status === '' ? 'selected' : '' ?>>Choose a status</option>
							<?php foreach ($allowedRoles as $value => $label) {
								$taken = ($value === 'barangay_captain' && $captainExists); ?>
								<option value="<?php echo $value ?>" <?php echo $status === $value ? 'selected' : '' ?> <?php echo $taken ? 'disabled' : '' ?>>
									<?php echo htmlspecialchars($label) . ($taken ? ' (already assigned)' : '') ?>
								</option>
							<?php } ?>
						</select>
					</div>

					<div class="col-12 col-md-8">
						<label for="address" class="form-label">Address</label>
						<input type="text" class="form-control" id="address" name="address" placeholder="e.g. Washingan, Kennon Rd." value="<?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?>" required>
					</div>
					<div class="col-12 col-md-4">
						<label for="contact" class="form-label">Contact No.</label>
						<input type="text" class="form-control" id="contact" name="contact" value="<?php echo htmlspecialchars($contact, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 09776655520" required>
					</div>

					<div class="col-12 col-md-6">
						<label for="username" class="form-label">Username</label>
						<input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. marieS" required>
					</div>
					<div class="col-12 col-md-6">
						<label for="password" class="form-label">Password</label>
						<input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required>
					</div>

					<div class="col-12 d-flex flex-wrap gap-2 mt-4">
						<button type="submit" name="register" class="btn btn-primary">Create Account</button>
						<a href="manage_accounts.php" class="btn btn-warning">Cancel</a>
					</div>
				</div>
			</form>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>