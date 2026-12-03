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
if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

<<<<<<< HEAD
=======
if (!isset($_SESSION['ID']) || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

// Save the clicked complaint ID in the session, then clean the URL.
if (isset($_POST['edit_id'])) {
	$_SESSION['edit_id'] = $_POST['edit_id'];
	header("location:edit_complain.php");
	exit();
}

// Get the complaint ID from the URL.
if (!isset($_SESSION['edit_id'])) {
	header("location:index.php");
	exit();
}
$id = (int) $_SESSION['edit_id'];

// Load the current complaint (only if it belongs to the user).
$select = $pdo->prepare("SELECT * FROM complaints WHERE ID = ? AND acc_id = ?");
$select->execute([$id, $_SESSION['ID']]);
$row = $select->fetch();

// Only Pending complaints can be edited.
if (!$row || $row['status'] != 'Pending') {
	header("location:index.php");
	exit();
}

$error = "";

$description = $row['description'];
$street      = $row['street'];
$landmark    = $row['landmark'];

// Save changes when the form is submitted.
if (isset($_POST['update'])) {
	csrf_check();

	// make sure this form belongs to the complaint opened in this tab
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
	if (isset($_POST['edit_id'])) {
		csrf_check();
		$_SESSION['edit_id'] = (int) $_POST['edit_id'];
		header("location:edit_complain.php");
		exit();
	}

<<<<<<< HEAD
	if (!isset($_SESSION['edit_id'])) {
		header("location:index.php");
		exit();
	}
	$id = $_SESSION['edit_id'];

	$select = $pdo->prepare("SELECT * FROM complaints WHERE ID = ? AND acc_id = ?");
	$select->execute([$id, $_SESSION['ID']]);
	$row = $select->fetch();

	if (!$row || $row ['status'] != 'Pending') {
		header("location:index.php");
		exit(); 
=======
	$description = mb_substr(trim($_POST['description'] ?? ''), 0, 1000);
	$street      = mb_substr(trim($_POST['street'] ?? ''), 0, 100);
	$landmark    = mb_substr(trim($_POST['landmark'] ?? ''), 0, 100);

	if ($description == '' || $street == '') {
		$error = "Please fill in all required fields.";
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
	}

	// Keep the old photo unless a new one is uploaded.
	$photo_path = $row['photo_path'];
	$newFile = '';

<<<<<<< HEAD
	if (isset($_POST['update'])) {
		$description = $_POST['description'];
		$street = $_POST['street'];
		$landmark = $_POST['landmark'];

		$photo_path = $row['photo_path'];
=======
	$hasNewPhoto = isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE;

	if ($error == '' && $hasNewPhoto) {
		if ($_FILES['photo']['error'] != UPLOAD_ERR_OK) {
			$error = "Photo upload failed. The file may be too big.";
		} elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
			$error = "Image must be 5 MB or smaller.";
		} else {
			// check the real image type
			$info = @getimagesize($_FILES['photo']['tmp_name']);
			$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

			if ($info === false || !isset($types[$info[2]])) {
				$error = "Only JPG, PNG, or WEBP images are allowed.";
			} else {
				$ext = $types[$info[2]];
				$newName = uniqid('complaint_') . '.' . $ext;
				$newFile = __DIR__ . '/uploads/' . $newName;

				if (save_clean_image($_FILES['photo']['tmp_name'], $ext, $newFile)) {
					$photo_path = 'uploads/' . $newName;
				} else {
					$newFile = '';
					$error = "That file could not be saved as an image.";
				}
			}
		}
	}

	if ($error == "") {
		$update = $pdo->prepare("UPDATE complaints SET
				description = :description,
				street = :street,
				landmark = :landmark,
				photo_path = :photo_path
				WHERE ID = :id AND acc_id = :acc_id AND status = 'Pending'");

		$saved = $update->execute([
			':description' => $description,
			':street' => $street,
			':landmark' => $landmark,
			':photo_path' => $photo_path,
			':id' => $id,
			':acc_id' => $_SESSION['ID']
		]);

		if ($saved) {
			// the new photo is saved
			if ($newFile != '' && $row['photo_path'] != '') {
				$old = __DIR__ . '/uploads/' . basename($row['photo_path']);
				if (is_file($old)) {
					unlink($old);
				}
			}
			unset($_SESSION['edit_id']);
			header("location:index.php");
			exit();
		} else {
			// don't leave the new photo behind
			if ($newFile != '' && is_file($newFile)) {
				unlink($newFile);
			}
			$error = "Something went wrong. Please try again.";
		}
	}
}
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Edit Complaint</title>
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<style>
		/* centered column (kept as direct children of <body> so barangay.css still styles the form) */
		body > h1, body > p, body > form { max-width: 820px; margin-left: auto; margin-right: auto; }
		.photo-link { display: inline-block; cursor: zoom-in; }
		/* gold Cancel button (same look as the Cancel buttons on the other pages) */
		a.cancel-btn {
			display: inline-block; vertical-align: middle;
			background: var(--gold); color: var(--navy-dark);
			border: 2px solid var(--gold); border-radius: 6px;
			padding: .75rem 1.8rem; line-height: 1.4; font-size: 1.2rem;
			font-family: var(--font-body); font-weight: 700; letter-spacing: .02em;
			text-decoration: none; cursor: pointer;
		}
		/* larger Update button (beats the plain-button rule in barangay.css) */
		button[name="update"]:not(.btn):not(.btn-close) {
			padding: .75rem 1.8rem; font-size: 1.2rem; margin-right: .5rem; vertical-align: middle;
		}
		a.cancel-btn:hover { background: #ffc933; border-color: #ffc933; color: var(--navy-dark); }
		.lightbox {
			position: fixed; inset: 0; z-index: 2000;
			display: flex; flex-direction: column;
			align-items: center; justify-content: center;
			gap: 1rem; padding: 1rem;
			background: rgba(0, 0, 0, .88); cursor: zoom-out;
		}
		.lightbox[hidden] { display: none; }
		.lightbox img {
			max-width: 96vw; max-height: 82vh; object-fit: contain;
			background: #fff; border: 4px solid #fff; border-radius: 6px;
		}
		.lightbox button.lightbox-close {
			background: #f1b600 !important; color: #1a1a1a !important; border: 0;
			font-size: 1.3rem; padding: .6rem 1.6rem;
		}
		.lightbox button.lightbox-close:hover { background: #0b2a5c !important; color: #fff !important; }
	</style>
</head>

<body>
	<h1>Edit Complaint</h1>
	<p>Reference No.: <?php echo htmlspecialchars($row['reference_no']); ?></p>

	<?php if ($error != ''): ?>
		<p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
	<?php endif; ?>

	<form method="post" enctype="multipart/form-data">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="complaint_id" value="<?php echo (int) $id; ?>">
		<p>
			Description:<br>
			<textarea name="description" rows="4" cols="40" maxlength="1000" required><?php echo htmlspecialchars($description); ?></textarea>
		</p>
		<p>
			Street:<br>
			<input type="text" name="street" value="<?php echo htmlspecialchars($street); ?>" maxlength="100" required>
		</p>
		<p>
			Landmark:<br>
			<input type="text" name="landmark" value="<?php echo htmlspecialchars($landmark); ?>" maxlength="100">
		</p>
		<p>
			Current Photo:<br>
			<?php if ($row['photo_path'] != ''): ?>
				<a href="../photo.php?id=<?php echo (int) $row['ID']; ?>" class="photo-link" title="Click to see it bigger">
					<img src="../photo.php?id=<?php echo (int) $row['ID']; ?>" width="150" alt="Current photo">
				</a><br>
				<small>Click the photo to see it bigger.</small>
			<?php else: ?>
				No photo
			<?php endif; ?>
		</p>
		<p>
			New Photo (optional):<br>
			<input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
		</p>
		<button type="submit" name="update">Update</button>
		<a href="index.php" class="cancel-btn">Cancel</a>
	</form>

	<div class="lightbox" id="lightbox" hidden>
		<button type="button" class="lightbox-close" id="lightboxClose">Close</button>
		<img id="lightboxImg" alt="Photo of the problem">
	</div>
	<script>
		// click a photo to see it big; click anywhere, press Close or Esc to go back
		(function() {
			var box = document.getElementById('lightbox');
			var big = document.getElementById('lightboxImg');
			document.addEventListener('click', function(e) {
				var link = e.target.closest('.photo-link');
				if (link) {
					e.preventDefault();
					big.src = link.getAttribute('href');
					box.hidden = false;
				} else if (e.target.closest('#lightbox')) {
					box.hidden = true;
				}
			});
			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') box.hidden = true;
			});
		})();
	</script>
</body>

</html>