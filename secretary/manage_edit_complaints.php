<?php
session_start();
require_once "../dbconn.php";
require_once "../update_photos.php";
require_once "../csrf.php";
date_default_timezone_set("Asia/Manila");

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'secretary') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

// the office this officer belongs to
$myDepartment = "Katarungang Pambarangay";

// [DESIGN 1] Colors for each status
$badge = [
	'Pending' => 'bg-warning text-white',
	'Under Investigation' => 'bg-info text-white',
	'Action Taken' => 'bg-primary text-white',
	'Resolved' => 'bg-success text-white',
	'Rejected' => 'bg-danger text-white'
];

// Save the clicked complaint ID in the session, then clean the URL.
if (isset($_POST['manage_id'])) {
	csrf_check();
	$_SESSION['manage_id'] = (int) $_POST['manage_id'];
	header("location:manage_edit_complaints.php");
	exit();
}

if (!isset($_SESSION['manage_id'])) {
	header("location:manage_complaints.php");
	exit();
}
$id = (int) $_SESSION['manage_id'];

// Load the complaint.
$select = $pdo->prepare("SELECT * FROM complaints WHERE ID = ?");
$select->execute([$id]);
$row = $select->fetch();

if (!$row) {
	header("location:manage_complaints.php");
	exit();
}

// complaints of other departments: the secretary can only assign an officer
$isOwnDept = ($row['department'] == $myDepartment);

$error = "";

$roleFor = [
	'Katarungang Pambarangay' => 'secretary',
	'Health and Sanitation'   => 'health_officer',
	'Environment'             => 'environment_officer'
];
$maxOpen = 7;
$prep = $pdo->prepare("SELECT accounts.ID, accounts.firstname, accounts.lastname,
		(SELECT COUNT(*) FROM complaints
		 WHERE complaints.assigned_to = accounts.ID
		 AND complaints.status NOT IN ('Resolved', 'Rejected')) AS open_count
	FROM accounts WHERE accounts.status = ?");
$prep->execute([$roleFor[$row['department']] ?? '']);
$officers = $prep->fetchAll();

$isClosed = ($row['status'] == 'Resolved' || $row['status'] == 'Rejected');

$canEdit = !$isClosed;

// Save when the Update button is pressed.
if ($canEdit && isset($_POST['update'])) {
	csrf_check();

	// make sure this form belongs to the complaint opened in this tab
	if ((int) ($_POST['complaint_id'] ?? 0) !== $id) {
		header("location:manage_complaints.php");
		exit();
	}

	// other departments: only the assigned officer can be saved
	if (!$isOwnDept) {
		$assigned = $_POST['assigned_to'] ?? '';
		$assigned = in_array($assigned, array_column($officers, 'ID')) ? (int)$assigned : null;

		foreach ($officers as $o) {
			if ($o['ID'] == $assigned && $o['open_count'] >= $maxOpen && $row['assigned_to'] != $assigned) {
				header("location:manage_edit_complaints.php");
				exit();
			}
		}

		$pdo->prepare("UPDATE complaints SET assigned_to = :a, last_update = NOW() WHERE ID = :id")
			->execute([':a' => $assigned, ':id' => $id]);
		unset($_SESSION['manage_id']);
		header("location:manage_complaints.php");
		exit();
	}

	$status = $_POST['status'] ?? '';
	$priority = $_POST['priority'] ?? '';

	// Empty priority means "Not set".
	if ($priority == '') {
		$priority = null;
	}

	// Empty or wrong deadline means "Not set".
	$deadline = $_POST['deadline'] ?? '';
	$deadlineDate = DateTime::createFromFormat('Y-m-d', $deadline);
	if (!$deadlineDate || $deadlineDate->format('Y-m-d') !== $deadline) {
		$deadline = null;
	}

	// Past dates are not allowed (an unchanged old deadline is still fine)
	$pastDeadline = ($deadline != null && $deadline < date("Y-m-d") && $deadline != $row['deadline']);

	// Notes for the resident (what was done, or why it was rejected)
	$remarks = trim($_POST['officer_remarks'] ?? '');
	$remarks = mb_substr($remarks, 0, 1000);
	if ($remarks == '') {
		$remarks = null;
	}

	// Only allow these statuses and priorities.
	$statuses = ['Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'];
	if ($row['status'] != 'Pending') {
		$statuses = ['Under Investigation', 'Action Taken', 'Resolved', 'Rejected'];
	}
	$priorities = ['Low', 'Medium', 'High'];

	if (!$pastDeadline && in_array($status, $statuses) && ($priority == null || in_array($priority, $priorities)) && !($status == 'Rejected' && $remarks == null)) {

		$responded = $row['date_responded'];
		$resolved = $row['date_resolved'];

		// First time it leaves Pending = responded.
		if ($status != 'Pending' && $responded == '') {
			$responded = date("Y-m-d H:i:s");
		}

		// First time it becomes Resolved = resolved.
		if ($status == 'Resolved' && $resolved == '') {
			$resolved = date("Y-m-d H:i:s");
		}

		// assigned officer: own department = the secretary herself
		$assigned = $_POST['assigned_to'] ?? '';
		$assigned = in_array($assigned, array_column($officers, 'ID')) ? (int)$assigned : null;
		if (!isset($_POST['assigned_to'])) { $assigned = (int) $_SESSION['ID']; }

		$photoError = save_update_photos($pdo, (int) $id, (int) $_SESSION['ID']);

		if ($photoError != '') {
			$error = $photoError;
		} else {
			$update = $pdo->prepare("UPDATE complaints SET status = :status, priority = :priority, deadline = :deadline, assigned_to = :assigned, officer_remarks = :remarks, date_responded = :responded, date_resolved = :resolved, last_update = NOW() WHERE ID = :id");
			$update->execute([
				':status' => $status,
				':priority' => $priority,
				':deadline' => $deadline,
				':assigned' => $assigned,
				':remarks' => $remarks,
				':responded' => $responded,
				':resolved' => $resolved,
				':id' => $id
			]);

			unset($_SESSION['manage_id']);
			header("location:manage_complaints.php");
			exit();
		}
	} else {
		if ($pastDeadline) {
			$error = "The deadline cannot be a past date.";
		} elseif ($status == 'Rejected' && $remarks == null) {
			$error = "Please explain why this complaint is rejected.";
		} else {
			$error = "Invalid status or priority.";
		}
	}
}

?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Update Complaint Status</title>

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
	<style>
		/* details on the left, photo in the free space beside them */
		.details-layout {
			display: flex;
			flex-wrap: wrap;
			gap: 1.5rem;
			align-items: flex-start;
		}

		.details-text {
			flex: 1 1 260px;
			min-width: 0;
		}

		.details-photo {
			flex: 0 0 auto;
			max-width: 100%;
			text-align: center;
		}

		.details-photo img {
			width: 260px;
			max-width: 100%;
		}

		/* preview of the photos the officer just picked */
		.preview-row {
			display: flex;
			flex-wrap: wrap;
			gap: .75rem;
			margin-top: .75rem;
		}

		.preview-row .photo-link img {
			width: 140px;
			height: 105px;
			object-fit: cover;
			border: 2px solid #d9d2c0;
			border-radius: .5rem;
		}

		.photo-link {
			display: inline-block;
			cursor: zoom-in;
		}

		.lightbox {
			position: fixed;
			inset: 0;
			z-index: 2000;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			gap: 1rem;
			padding: 1rem;
			background: rgba(0, 0, 0, .88);
			cursor: zoom-out;
		}

		.lightbox[hidden] {
			display: none;
		}

		.lightbox img {
			max-width: 96vw;
			max-height: 82vh;
			object-fit: contain;
			background: #fff;
			border: 4px solid #fff;
			border-radius: 6px;
		}

		.lightbox button.lightbox-close {
			background: #f1b600 !important;
			color: #1a1a1a !important;
			border: 0;
			font-size: 1.3rem;
			padding: .6rem 1.6rem;
		}

		.lightbox button.lightbox-close:hover {
			background: #0b2a5c !important;
			color: #fff !important;
		}
	</style>
</head>

<body>
	<?php require_once "sidebar.php"; ?>

	<div class="container-fluid p-4">
		<h1>Update Complaint Status</h1>

		<!-- [DESIGN 6] Red box for error messages -->
		<?php if ($error != ''): ?>
			<div class="alert alert-danger fs-5"><?php echo htmlspecialchars($error); ?></div>
		<?php endif; ?>

		<div class="row">

			<!-- [DESIGN 7] Complaint details (read-only) in a card -->
			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 h-100">
					<h4 class="mb-3">Complaint Details</h4>
					<div class="details-layout">
						<div class="details-text">
							<p class="mb-2"><strong>Reference No.:</strong> <?php echo htmlspecialchars($row['reference_no']); ?></p>
							<p class="mb-2"><strong>Department:</strong> <?php echo htmlspecialchars($row['department']); ?></p>
							<p class="mb-2"><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
							<p class="mb-2"><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
							<p class="mb-2"><strong>Address:</strong> <?php echo htmlspecialchars($row['street'] . ', ' . $row['barangay']); ?></p>
							<p class="mb-2"><strong>Date sent:</strong> <?php echo date("M d, Y", strtotime($row['date_submitted'])); ?></p>
							<p class="mb-0">
								<strong>Current Status:</strong>
								<span class="badge fs-6 <?php echo $badge[$row['status']] ?? 'bg-secondary'; ?>">
									<?php echo htmlspecialchars($row['status']); ?>
								</span>
							</p>
						</div>
						<?php if ($row['photo_path'] != ''): ?>
							<?php $mediaIsVideo = in_array(strtolower(pathinfo($row['photo_path'], PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']); ?>
							<div class="details-photo">
								<?php if ($mediaIsVideo): ?>
									<video src="../photo.php?id=<?php echo (int) $row['ID']; ?>" controls preload="metadata" playsinline
										style="display:block; width:260px; max-width:100%; height:auto; max-height:240px; object-fit:contain; background:#000; border-radius:.5rem;"></video>
									<p class="small mb-0">Tap play to watch the video.</p>
								<?php else: ?>
									<a href="../photo.php?id=<?php echo (int) $row['ID']; ?>" class="photo-link" title="Click to see it bigger">
										<img src="../photo.php?id=<?php echo (int) $row['ID']; ?>" class="img-thumbnail" alt="Photo of the problem" loading="lazy">
									</a>
									<p class="small mb-0">Click the photo to see it bigger.</p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- [DESIGN 8] Update form in a card -->
			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 h-100">
					<h4 class="mb-3">Update</h4>
					<form method="post" enctype="multipart/form-data">
						<?php echo csrf_field(); ?>
						<input type="hidden" name="complaint_id" value="<?php echo (int) $id; ?>">

						<?php if (!$canEdit): ?>
							<div class="alert alert-warning">
								This complaint is closed. Only the captain can reopen it.
							</div>
						<?php endif; ?>

						<?php if (!$isOwnDept): ?>
							<div class="alert alert-info">This complaint belongs to <?php echo htmlspecialchars($row['department']); ?>. You can only assign an officer.</div>
						<?php endif; ?>

						<fieldset <?php echo $canEdit ? '' : 'disabled'; ?>>

							<?php if ($isOwnDept): ?>
								<div class="mb-3">
									<label for="status" class="form-label fw-bold">Status</label>
									<select name="status" id="status" class="form-select form-select-lg">
										<option value="Pending" <?php if ($row['status'] == 'Pending') echo 'selected';
																else echo 'disabled hidden'; ?>>Pending</option>
										<option value="Under Investigation" <?php if ($row['status'] == 'Under Investigation') echo 'selected'; ?>>Under Investigation</option>
										<option value="Action Taken" <?php if ($row['status'] == 'Action Taken') echo 'selected'; ?>>Action Taken</option>
										<option value="Resolved" <?php if ($row['status'] == 'Resolved') echo 'selected'; ?>>Resolved</option>
										<option value="Rejected" <?php if ($row['status'] == 'Rejected') echo 'selected'; ?>>Rejected</option>
									</select>
								</div>

								<div class="mb-3">
									<label for="priority" class="form-label fw-bold">Priority</label>
									<select name="priority" id="priority" class="form-select form-select-lg">
										<option value="" <?php if ($row['priority'] == '') echo 'selected'; ?>>Not set</option>
										<option value="Low" <?php if ($row['priority'] == 'Low') echo 'selected'; ?>>Low</option>
										<option value="Medium" <?php if ($row['priority'] == 'Medium') echo 'selected'; ?>>Medium</option>
										<option value="High" <?php if ($row['priority'] == 'High') echo 'selected'; ?>>High</option>
									</select>
								</div>

								<div class="mb-4">
									<label for="deadline" class="form-label fw-bold">Deadline</label>
									<!-- [SECURITY 6] htmlspecialchars on the deadline -->
									<input type="date" name="deadline" id="deadline" class="form-control form-control-lg" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($row['deadline'] ?? ''); ?>">
								</div>
							<?php endif; ?>

							<?php if (!$isOwnDept): ?>
								<div class="mb-3">
									<label for="assigned_to" class="form-label fw-bold">Assigned To</label>
									<select name="assigned_to" id="assigned_to" class="form-select form-select-lg">
										<option value="">Not assigned</option>
										<?php foreach ($officers as $o): ?>
											<?php $isBusy = ($o['open_count'] >= $maxOpen && $row['assigned_to'] != $o['ID']); ?>
											<option value="<?php echo (int)$o['ID']; ?>" <?php if ($row['assigned_to'] == $o['ID']) echo 'selected'; ?> <?php if ($isBusy) echo 'disabled'; ?>>
												<?php echo htmlspecialchars($o['firstname'] . ' ' . $o['lastname']); ?><?php if ($isBusy) echo ' (BUSY)'; ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							<?php endif; ?>

							<?php if ($isOwnDept): ?>
								<div class="mb-4">
									<label for="officer_remarks" class="form-label fw-bold">Notes for the Resident</label>
									<textarea name="officer_remarks" id="officer_remarks" class="form-control form-control-lg" rows="3" maxlength="1000" placeholder="What was done, or why it was rejected"><?php echo htmlspecialchars($_POST['officer_remarks'] ?? $row['officer_remarks'] ?? ''); ?></textarea>
									<div class="form-text">Required if you reject the complaint. The resident will see this.</div>
								</div>
								<div class="mb-4">
									<label for="update_photos" class="form-label fw-bold">Add Photos or a Video (optional)</label>
									<input type="file" name="update_photos[]" id="update_photos" class="form-control form-control-lg" accept="image/jpeg,image/png,image/webp,video/*" multiple>
								<div class="form-text">Up to 3 files. Photos 5 MB each, videos <?php echo VIDEO_MAX_MB; ?> MB and <?php echo VIDEO_MAX_SECONDS; ?> seconds at most. The resident will see them.</div>									<div class="preview-row" id="previewRow"></div>
								</div>
							<?php endif; ?>
							<div class="d-flex flex-wrap gap-2">
								<button type="submit" name="update" class="btn btn-primary btn-lg">Update</button>
								<a href="manage_complaints.php" class="btn btn-warning btn-lg">Cancel</a>
							</div>
						</fieldset>


					</form>
				</div>
			</div>

		</div>
	</div>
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

		// show a small preview of each photo picked; click one to see it big (same page)
		(function() {
			var input = document.getElementById('update_photos');
			var row = document.getElementById('previewRow');
			if (!input || !row) return;
			input.addEventListener('change', function() {
				row.innerHTML = '';
				Array.from(input.files).forEach(function(f) {
					if (!f.type.startsWith('image/')) return;
					var url = URL.createObjectURL(f);
					var a = document.createElement('a');
					a.href = url;
					a.className = 'photo-link';
					a.title = 'Click to see it bigger';
					var img = document.createElement('img');
					img.src = url;
					img.alt = f.name;
					a.appendChild(img);
					row.appendChild(a);
				});
			});
		})();
	</script>
	<?php require_once "sidebar_end.php"; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>