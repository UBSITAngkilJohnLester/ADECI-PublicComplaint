<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";
require_once "../image_clean.php";

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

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
		}
	}

	// saves the photo only if everything is fine
	if (empty($errors) && $ext != '') {
		$newName = uniqid('complaint_') . '.' . $ext;

		if (save_clean_image($_FILES['photo']['tmp_name'], $ext, __DIR__ . '/uploads/' . $newName)) {
			$photoPath = 'uploads/' . $newName;
		} else {
			$errors[] = "That file could not be saved as an image.";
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
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<body class="page-submit">
	<?php include "side_start.php"; ?>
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
	<?php include "side_end.php"; ?>
</body>

</html>