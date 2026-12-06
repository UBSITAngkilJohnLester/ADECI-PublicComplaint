<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";
require_once "../image_clean.php";
require_once "../video_clean.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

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
	if (isset($_POST['edit_id'])) {
		csrf_check();
		$_SESSION['edit_id'] = (int) $_POST['edit_id'];
		header("location:edit_complain.php");
		exit();
	}

	$description = mb_substr(trim($_POST['description'] ?? ''), 0, 1000);
	$street      = mb_substr(trim($_POST['street'] ?? ''), 0, 100);
	$landmark    = mb_substr(trim($_POST['landmark'] ?? ''), 0, 100);

	if ($description == '' || $street == '') {
		$error = "Please fill in all required fields.";
	}

	// Keep the old photo unless a new one is uploaded.
	$photo_path = $row['photo_path'];
	$newFile = '';

	$hasNewPhoto = isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE;

	if ($error == '' && $hasNewPhoto) {
		$origExt = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
		$isVideo = in_array($origExt, ['mp4', 'mov', 'webm']);

		if ($_FILES['photo']['error'] != UPLOAD_ERR_OK) {
			$error = "Photo upload failed. The file may be too big.";
		} elseif ($isVideo) {
			if ($_FILES['photo']['size'] > VIDEO_MAX_MB * 1024 * 1024) {
				$error = "The video must be " . VIDEO_MAX_MB . " MB or smaller.";
			} elseif (function_exists('finfo_open') && strpos(finfo_file(finfo_open(FILEINFO_MIME_TYPE), $_FILES['photo']['tmp_name']), 'video/') !== 0) {
				$error = "That file is not a real video.";
			} else {
				$newName = uniqid('complaint_') . '.' . $origExt;
				$newFile = __DIR__ . '/uploads/' . $newName;
				$result = save_clean_video($_FILES['photo']['tmp_name'], $origExt, $newFile);

				if ($result === true) {
					$photo_path = 'uploads/' . $newName;
				} else {
					$newFile = '';
					$error = $result;
				}
			}
		} elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
			$error = "Image must be 5 MB or smaller.";
		} else {
			// check the real image type
			$info = @getimagesize($_FILES['photo']['tmp_name']);
			$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

			if ($info === false || !isset($types[$info[2]])) {
				$error = "Only JPG, PNG, WEBP photos or MP4, MOV, WEBM videos are allowed.";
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
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<body class="page-edit">
	<?php include "side_start.php"; ?>
	<h1>Edit Complaint</h1>
	<h2>Reference No.: <?php echo htmlspecialchars($row['reference_no']); ?></h2>

	<?php if ($error != ''): ?>
		<p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
	<?php endif; ?>

	<form method="post" enctype="multipart/form-data">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="complaint_id" value="<?php echo (int) $id; ?>">
		<div class="edit-layout">
			<div class="edit-photo">
				<?php if ($row['photo_path'] != ''): ?>
					<?php $currentIsVideo = in_array(strtolower(pathinfo($row['photo_path'], PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']); ?>
					<?php if ($currentIsVideo): ?>
						<video src="../photo.php?id=<?php echo (int) $row['ID']; ?>" controls preload="metadata" playsinline
							style="display:block; width:100%; max-width:320px; height:auto; max-height:240px; object-fit:contain; background:#000; border:2px solid #d9d2c0; border-radius:.5rem;"></video>
						<small>Current video.</small>
					<?php else: ?>
						<a href="../photo.php?id=<?php echo (int) $row['ID']; ?>"
							class="photo-link"
							title="Click to see it bigger">

							<img src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
								alt="Current complaint photo">
						</a>

						<small>Click the photo to see it bigger.</small>
					<?php endif; ?>
				<?php else: ?>
					<p>No photo available.</p>
				<?php endif; ?>
			</div>
			<div class="edit-fields">
				<label>
					Street:
					<input type="text" name="street"
						value="<?php echo htmlspecialchars($street); ?>"
						maxlength="100" required>
				</label>
				<label>
					Landmark:
					<input type="text" name="landmark"
						value="<?php echo htmlspecialchars($landmark); ?>"
						maxlength="100">
				</label>
				<label>
					Description:
					<textarea name="description" rows="6"
						maxlength="1000" required><?php echo htmlspecialchars($description); ?></textarea>
				</label>
				<label>
					New Photo or Video (optional):
					<input type="file" name="photo"
						accept="image/jpeg,image/png,image/webp,video/*">
					<small>Videos can be up to <?php echo VIDEO_MAX_SECONDS; ?> seconds. <?php echo video_tool_ok(FFMPEG_PATH) ? 'Longer videos are cut to the first ' . VIDEO_MAX_SECONDS . ' seconds.' : 'Longer videos are not accepted.'; ?></small>
				</label>
				<div class="edit-actions">
					<button type="submit" name="update" class="act-btn">
						Update
					</button>
					<button type="button" class="act-btn cancel-btn"
						onclick="window.location.href='index.php'">
						Cancel
					</button>
				</div>

			</div>
		</div>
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
	<?php include "side_end.php"; ?>
</body>

</html>