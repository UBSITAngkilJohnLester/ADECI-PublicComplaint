<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";
require_once "../image_clean.php";

<<<<<<< HEAD
	$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
	$prep->execute([$_SESSION['ID']]);
	$account = $prep->fetch();
=======
//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

if (!isset($_SESSION['ID']) || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

$errors = [];

// retrieves the category
$category = $_POST['category'] ?? $_GET['category'] ?? '';

$sql = "SELECT * FROM categories WHERE category = ?";
$prep = $pdo->prepare($sql);
$prep->execute([$category]);
$rows = $prep->fetchAll();

// no valid category, It goes back to choosing a category
if (count($rows) < 1) {
	header("location:choose_category.php");
	exit();
}
$department = $rows[0]['department'];

// start empty, so the form has something to show on the first visit
$description = "";
$street      = "";
$landmark    = "";

if (isset($_POST['submit'])) {
	csrf_check();
	$description = trim($_POST['description']);
	$street      = trim($_POST['street']);
	$landmark    = trim($_POST['landmark']);
	$photoPath   = '';

	if ($description == '' || $street == '') {
		$errors[] = "Please fill in all required fields.";
	}

	// photo checks (optional)
	$ext = '';
	if ($_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE) {

<<<<<<< HEAD
	$category = $_POST['category'] ?? $_GET['category'] ?? '';

	$sql = "SELECT * FROM categories WHERE category = ?";
	$prep = $pdo->prepare($sql);
	$prep->execute([$category]);
	$rows = $prep->fetchAll();

	if (count($rows) < 1) {
		header("location:choose_category.php");
		exit();
	}
	$department = $rows[0]['department'];

	$description = "";
	$street      = "";
	$landmark    = "";

	if (isset($_POST['submit'])) {
		$description = trim($_POST['description']);
		$street      = trim($_POST['street']);
		$landmark    = trim($_POST['landmark']);
		$photoPath   = '';

		if ($description == '' || $street == '') {
			$errors[] = "Please fill in all required fields.";
		}

		$ext = '';
		if ($_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE) {

			if ($_FILES['photo']['error'] != UPLOAD_ERR_OK) {
				$errors[] = "Photo upload failed. The file may be too big.";
			} else {
				$ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

				if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
					$errors[] = "Only JPG, PNG, or WEBP images are allowed.";
				} elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
					$errors[] = "Image must be 5 MB or smaller.";
				} elseif (getimagesize($_FILES['photo']['tmp_name']) === false) {
					$errors[] = "That file is not a real image.";
				}
=======
		if ($_FILES['photo']['error'] != UPLOAD_ERR_OK) {
			$errors[] = "Photo upload failed. The file may be too big.";
		} else {
			$ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
				$errors[] = "Only JPG, PNG, or WEBP images are allowed.";
			} elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
				$errors[] = "Image must be 5 MB or smaller.";
			} elseif (getimagesize($_FILES['photo']['tmp_name']) === false) {
				$errors[] = "That file is not a real image.";
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
			}
		}
	}

<<<<<<< HEAD
		if (empty($errors) && $ext != '') {
			$newName = uniqid('complaint_') . '.' . $ext;
			move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $newName);
			$photoPath = 'uploads/' . $newName;
		}


		if (empty($errors)) {
			$barangay = "Camp 7";
			$reference  = "CMP-" . date("Ymd") . "-" . rand(1000, 9999);

			$insert = "INSERT INTO complaints(reference_no, department, category, description, barangay, street, landmark, photo_path, status, acc_id)
				VALUES(:reference, :department, :category, :description, :barangay, :street, :landmark, :photo, 'Pending', :accId)";
			$prep = $pdo->prepare($insert);
			$saved = $prep->execute([
				":reference" => $reference,
				":department" => $department,
				":category" => $category,
				":description" => $description,
				":barangay" => $barangay,
				":street" => $street,
				":landmark" => $landmark,
				":photo" => $photoPath,
				":accId" => $_SESSION['ID']
			]);


			if ($saved) {
				$_SESSION['success'] = "Complaint successfully added! Your reference number is: " . $reference;
				header("location:index.php");
				exit();
			} else {
				$errors[] = "Something went wrong. Please try again.";
			}
=======
	// saves the photo only if everything is fine
	if (empty($errors) && $ext != '') {
		$newName = uniqid('complaint_') . '.' . $ext;

		if (save_clean_image($_FILES['photo']['tmp_name'], $ext, __DIR__ . '/uploads/' . $newName)) {
			$photoPath = 'uploads/' . $newName;
		} else {
			$errors[] = "That file could not be saved as an image.";
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
		}
	}


	//if no errors, the function is allowed to run
	if (empty($errors)) {
		$barangay = "Camp 7";
		$reference  = "CMP-" . date("Ymd") . "-" . rand(1000, 9999);

		$deadline = date("Y-m-d", strtotime("+" . DEFAULT_DEADLINE_DAYS . " days"));

		$insert = "INSERT INTO complaints(reference_no, department, category, description, barangay, street, landmark, photo_path, status, deadline, acc_id)
		VALUES(:reference, :department, :category, :description, :barangay, :street, :landmark, :photo, 'Pending', :deadline, :accId)";
		$prep = $pdo->prepare($insert);
		$saved = $prep->execute([
			":reference" => $reference,
			":department" => $department,
			":category" => $category,
			":description" => $description,
			":barangay" => $barangay,
			":street" => $street,
			":landmark" => $landmark,
			":photo" => $photoPath,
			":deadline" => $deadline,
			":accId" => $_SESSION['ID']
		]);


		//condition if it was succesful
		if ($saved) {
			$_SESSION['success'] = "Complaint successfully added! Your reference number is: " . $reference;
			header("location:index.php");
			exit();
		} else {
			if ($photoPath != '' && is_file(__DIR__ . '/' . $photoPath)) {
				unlink(__DIR__ . '/' . $photoPath);
			}
			$errors[] = "Something went wrong. Please try again.";
		}
	}
}
?>


<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Submit Complaint</title>
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<style>
		/* one centered column: title and form line up, so the eyes move less */
		.form-wrap {
			max-width: 760px;
			margin: 0 auto;
			padding: 0 1rem 2rem;
		}

		.form-wrap form,
		.form-wrap table {
			width: 100%;
		}

		.form-wrap td:first-child {
			width: 35%;
		}

		.form-wrap textarea,
		.form-wrap input[type="text"] {
			width: 100%;
			box-sizing: border-box;
		}

		.form-wrap input[type="text"]+input[type="text"] {
			margin-top: .6rem;
		}

		/* big buttons for seniors: natural width, side by side, not stretched */
		.form-wrap .big-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: auto;
			min-height: 3.4rem;
			padding: .8rem 2.25rem;
			margin: .5rem .75rem .25rem 0;
			font-size: 1.35rem;
			font-weight: 700;
			line-height: 1.2;
			border-radius: .6rem;
			border: 2px solid #0b2a5b;
			text-decoration: none;
			cursor: pointer;
			box-sizing: border-box;
		}

		.form-wrap .submit-btn {
			background: #0b2a5b;
			color: #fff;
		}

		.form-wrap .submit-btn:hover {
			background: #071d41;
			border-color: #071d41;
		}

		/* same look as the Cancel (.back-btn) on choose_category.php: white with navy outline */
		.form-wrap .cancel-btn {
			background: #fff;
			border-color: #0b2a5b;
			color: #0b2a5b;
		}

		.form-wrap .cancel-btn:hover {
			background: #0b2a5b;
			color: #fff;
		}

		.form-wrap .big-btn:focus-visible {
			outline: 3px solid #f1b600;
			outline-offset: 2px;
		}
	</style>
</head>

<body>
	<div class="form-wrap">
		<h1>COMPLAINT SUBMISSION</h1>

		<?php foreach ($errors as $error): ?>
			<p style="color: red;"><?php echo $error; ?></p>
		<?php endforeach; ?>

		<form method="POST" enctype="multipart/form-data">
			<?php echo csrf_field(); ?>
			<table>
				<tr>
					<td>Complaint Category</td>
					<td>
						<strong><?php echo $category; ?></strong>
						<input type="hidden" name="category" value="<?php echo $category; ?>">
						<a href="choose_category.php">Change</a>
					</td>
				</tr>
				<tr>
					<td>Description of Concern</td>
					<td><textarea name="description" rows="5" required><?php echo htmlspecialchars($description); ?></textarea></td>
				</tr>
				<tr>
					<td>Location Details</td>
					<td>
						<input type="text" name="street" value="<?php echo htmlspecialchars($street); ?>" placeholder="Purok / Sitio / Street" maxlength="100" required>
						<input type="text" name="landmark" value="<?php echo htmlspecialchars($landmark); ?>" placeholder="Nearest landmark (optional)" maxlength="100">
					</td>
				</tr>

				<tr>
					<td>Photo Evidence</td>
					<td>
						<input type="file" name="photo" id="photo" accept="image/*">
						<br>
						<img id="preview" src="" alt="Photo preview" width="200" style="display:none; margin-top:8px;">
					</td>
				</tr>
				<tr>
					<td colspan="2">
						<button type="submit" name="submit" class="big-btn submit-btn">Submit</button>
						<a href="choose_category.php" class="big-btn cancel-btn">Cancel</a>
					</td>
				</tr>

			</table>
		</form>
	</div>

	<script>
		document.getElementById('photo').addEventListener('change', function() {
			var preview = document.getElementById('preview');
			if (this.files && this.files[0]) {
				preview.src = URL.createObjectURL(this.files[0]);
				preview.style.display = 'block';
			} else {
				preview.src = '';
				preview.style.display = 'none';
			}
		});
	</script>
</body>

</html>