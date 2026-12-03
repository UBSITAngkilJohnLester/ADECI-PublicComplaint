<?php 
require_once __DIR__ . "/image_clean.php";

// Saves the photos chosen in <input type="file" name="update_photos[]" multiple>.
function save_update_photos(PDO $pdo, int $complaintId, int $accId): string
{
	if (!isset($_FILES['update_photos']) || !is_array($_FILES['update_photos']['name'])) {
		return '';
	}

	$files = $_FILES['update_photos'];
	$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
	$maxPhotos = 3;
	$saved = [];

	// if one photo fails, remove the ones already saved
	$undo = function () use (&$saved) {
		foreach ($saved as $s) {
			if (is_file($s[0])) {
				unlink($s[0]);
			}
		}
	};

	foreach ($files['name'] as $i => $originalName) {
		if ($files['error'][$i] == UPLOAD_ERR_NO_FILE) {
			continue;
		}
		if (count($saved) >= $maxPhotos) {
			$undo();
			return "You can add up to $maxPhotos photos at a time.";
		}
		if ($files['error'][$i] != UPLOAD_ERR_OK) {
			$undo();
			return "A photo upload failed. The file may be too big.";
		}
		if ($files['size'][$i] > 5 * 1024 * 1024) {
			$undo();
			return "Each photo must be 5 MB or smaller.";
		}

		$info = @getimagesize($files['tmp_name'][$i]);
		if ($info === false || !isset($types[$info[2]])) {
			$undo();
			return "Only JPG, PNG, or WEBP images are allowed.";
		}

		$ext = $types[$info[2]];
		$name = uniqid('update_') . '.' . $ext;
		$dest = __DIR__ . '/user/uploads/' . $name;

		if (!save_clean_image($files['tmp_name'][$i], $ext, $dest)) {
			$undo();
			return "A photo could not be saved as an image.";
		}

		$saved[] = [$dest, 'uploads/' . $name];
	}

	$insert = $pdo->prepare("INSERT INTO complaint_update_photos (complaint_id, acc_id, photo_path) VALUES (?, ?, ?)");
	foreach ($saved as $s) {
		if (!$insert->execute([$complaintId, $accId, $s[1]])) {
			$undo();
			return "Something went wrong while saving the photos.";
		}
	}

	return '';
}

// The photos officers added, for one or more complaints.
function get_update_photos(PDO $pdo, array $complaintIds): array
{
	if (count($complaintIds) == 0) {
		return [];
	}

	$complaintIds = array_map('intval', $complaintIds);
	$marks = implode(',', array_fill(0, count($complaintIds), '?'));

	$prep = $pdo->prepare("SELECT ID, complaint_id FROM complaint_update_photos WHERE complaint_id IN ($marks) ORDER BY ID");
	$prep->execute($complaintIds);

	$grouped = [];
	foreach ($prep->fetchAll() as $p) {
		$grouped[$p['complaint_id']][] = $p;
	}
	return $grouped;
}

// Removes the officer photos of a complaint
function delete_update_photos(PDO $pdo, int $complaintId): void
{
	$prep = $pdo->prepare("SELECT photo_path FROM complaint_update_photos WHERE complaint_id = ?");
	$prep->execute([$complaintId]);

	foreach ($prep->fetchAll() as $p) {
		$file = __DIR__ . '/user/uploads/' . basename($p['photo_path']);
		if (is_file($file)) {
			unlink($file);
		}
	}

	$prep = $pdo->prepare("DELETE FROM complaint_update_photos WHERE complaint_id = ?");
	$prep->execute([$complaintId]);
}
?>