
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

// Check account status and get the officer's name for activity logs.
$prep = $pdo->prepare("SELECT status, firstname, lastname FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'environment_officer') {
	session_destroy();
	header("location:../index.php");
	exit();
}

$actorName = trim(($account['firstname'] ?? '') . ' ' . ($account['lastname'] ?? ''));
$actorRole = $account['status'];

require_once "../check_password.php";

// The office this officer belongs to.
$myDepartment = "Environment";

// Colors for each status.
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
	header("location:complaints.php");
	exit();
}

$id = (int) $_SESSION['manage_id'];

// Load the complaint.
$select = $pdo->prepare("SELECT * FROM complaints WHERE ID = ?");
$select->execute([$id]);
$row = $select->fetch();

if (!$row) {
	header("location:complaints.php");
	exit();
}

// Officers can only open their own department's complaints.
if ($row['department'] != $myDepartment) {
	header("location:complaints.php");
	exit();
}

$error = "";

// Resolved and Rejected are closed: officers can no longer change them.
$isClosed = ($row['status'] == 'Resolved' || $row['status'] == 'Rejected');

// Only the officer the captain assigned the complaint to can change it.
$canEdit = ($row['assigned_to'] == $_SESSION['ID'] && !$isClosed);

// Save when the Update button is pressed.
if ($canEdit && isset($_POST['update'])) {
	csrf_check();

	$status = $_POST['status'] ?? '';
	$priority = $_POST['priority'] ?? '';

	// Empty priority means "Not set".
	if ($priority == '') {
		$priority = null;
	}

	// Empty deadline means "Not set".
	$deadline = $_POST['deadline'] ?? '';
	if ($deadline == '') {
		$deadline = null;
	}

	// A wrong date is treated as "Not set".
	if ($deadline != null && strtotime($deadline) == false) {
		$deadline = null;
	}

	// Past dates are not allowed (an unchanged old deadline is still fine).
	$pastDeadline = ($deadline != null && $deadline < date("Y-m-d") && $deadline != $row['deadline']);

	// Notes for the resident (what was done, or why it was rejected).
	$remarks = trim($_POST['officer_remarks'] ?? '');
	$remarks = mb_substr($remarks, 0, 1000);

	if ($remarks == '') {
		$remarks = null;
	}

	// Only allow these statuses.
	// Rejected is ONLY allowed while the current status is Pending.
	$statuses = [
		'Pending',
		'Under Investigation',
		'Action Taken',
		'Resolved'
	];

	if ($row['status'] == 'Pending') {
		$statuses[] = 'Rejected';
	}

	$priorities = ['Low', 'Medium', 'High'];

	if (
		!$pastDeadline &&
		in_array($status, $statuses) &&
		($priority == null || in_array($priority, $priorities)) &&
		!($status == 'Rejected' && $remarks == null)
	) {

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

		$photoError = save_update_photos($pdo, (int) $id, (int) $_SESSION['ID']);

		if ($photoError != '') {
			$error = $photoError;
		} else {
			try {
				// Update the complaint and save its status history together.
				$pdo->beginTransaction();

				$update = $pdo->prepare("
					UPDATE complaints
					SET
						status = :status,
						priority = :priority,
						deadline = :deadline,
						officer_remarks = :remarks,
						date_responded = :responded,
						date_resolved = :resolved,
						last_update = NOW()
					WHERE ID = :id
					AND assigned_to = :me
				");

				$update->execute([
					':status' => $status,
					':priority' => $priority,
					':deadline' => $deadline,
					':remarks' => $remarks,
					':responded' => $responded,
					':resolved' => $resolved,
					':id' => $id,
					':me' => $_SESSION['ID']
				]);

				// Add a history row only when the status actually changes.
				// Each change gets its own timestamp and previous rows are never overwritten.
				if ($row['status'] != $status) {
					$logStatusChange = $pdo->prepare("
						INSERT INTO complaint_activity_log
							(complaint_id, reference_no, category, activity_type, action, old_value, new_value, actor_name, actor_role, happened_at)
						VALUES
							(:complaint_id, :reference_no, :category, 'change', 'Status changed', :old_value, :new_value, :actor_name, :actor_role, NOW())
					");

					$logStatusChange->execute([
						':complaint_id' => $id,
						':reference_no' => $row['reference_no'],
						':category' => $row['category'],
						':old_value' => $row['status'],
						':new_value' => $status,
						':actor_name' => $actorName,
						':actor_role' => $actorRole
					]);
				}

				$pdo->commit();

				// [NOTIFICATIONS] added: tell the resident what changed. Placed after commit() so nobody is notified about an update that was rolled back.
				try { notify_complaint_update($pdo, $row, $status, $remarks, null, count(array_filter((array) ($_FILES['update_photos']['error'] ?? []), function ($e) { return $e == UPLOAD_ERR_OK; }))); } catch (Throwable $notifError) { error_log($notifError->getMessage()); }

				unset($_SESSION['manage_id']);
				header("location:complaints.php");
				exit();

			} catch (Throwable $e) {
				if ($pdo->inTransaction()) {
					$pdo->rollBack();
				}

				$error = "The complaint could not be updated. Please try again.";
			}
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
	<link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/flatly/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/officer.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<style>
	html {
		font-size: 112.5%;
	}
</style>

<body>
	<?php require_once "sidebar.php"; ?>

	<div class="container-fluid p-4">
		<h1>Update Complaint Status</h1>

		<?php if ($error != ''): ?>
			<div class="alert alert-danger fs-5">
				<?php echo htmlspecialchars($error); ?>
			</div>
		<?php endif; ?>

		<div class="row">

			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 h-100">
					<h4 class="mb-3">Complaint Details</h4>

					<div class="details-layout">
						<div class="details-text">
							<p class="mb-2">
								<strong>Reference No.:</strong>
								<?php echo htmlspecialchars($row['reference_no']); ?>
							</p>

							<p class="mb-2">
								<strong>Department:</strong>
								<?php echo htmlspecialchars($row['department']); ?>
							</p>

							<p class="mb-2">
								<strong>Category:</strong>
								<?php echo htmlspecialchars($row['category']); ?>
							</p>

							<p class="mb-2">
								<strong>Description:</strong>
								<?php echo htmlspecialchars($row['description']); ?>
							</p>

							<p class="mb-2">
								<strong>Address:</strong>
								<?php echo htmlspecialchars($row['street'] . ', ' . $row['barangay']); ?>
							</p>

							<p class="mb-2">
								<strong>Date sent:</strong>
								<?php echo date("M d, Y", strtotime($row['date_submitted'])); ?>
							</p>

							<p class="mb-0">
								<strong>Current Status:</strong>
								<span class="badge fs-6 <?php echo $badge[$row['status']] ?? 'bg-secondary'; ?>">
									<?php echo htmlspecialchars($row['status']); ?>
								</span>
							</p>
						</div>

						<?php if ($row['photo_path'] != ''): ?>
							<?php
							$mediaIsVideo = in_array(
								strtolower(pathinfo($row['photo_path'], PATHINFO_EXTENSION)),
								['mp4', 'mov', 'webm']
							);
							?>

							<div class="details-photo">
								<?php if ($mediaIsVideo): ?>
									<video
										src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
										controls
										preload="metadata"
										playsinline
										style="display:block; width:260px; max-width:100%; height:auto; max-height:240px; object-fit:contain; background:#000; border-radius:.5rem;">
									</video>

									<p class="small mb-0">Tap play to watch the video.</p>

								<?php else: ?>
									<a
										href="../photo.php?id=<?php echo (int) $row['ID']; ?>"
										class="photo-link"
										title="Click to see it bigger">

										<img
											src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
											class="img-thumbnail"
											alt="Photo of the problem"
											loading="lazy">
									</a>

									<p class="small mb-0">Click the photo to see it bigger.</p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 h-100">
					<h4 class="mb-3">Update</h4>

					<form method="post" enctype="multipart/form-data">
						<?php echo csrf_field(); ?>

						<?php if (!$canEdit): ?>
							<div class="alert alert-warning">
								<?php if ($isClosed): ?>
									This complaint is closed. Only the captain can reopen it.
								<?php elseif ($row['assigned_to'] == ''): ?>
									This complaint is not assigned to you yet. The captain has to assign it to you before you can update it.
								<?php else: ?>
									This complaint is assigned to another officer, so you can only view it.
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<fieldset <?php echo $canEdit ? '' : 'disabled'; ?>>

							<div class="mb-3">
								<label for="status" class="form-label fw-bold">
									Status
								</label>

								<select name="status" id="status" class="form-select form-select-lg">

									<option value="Pending"
										<?php
										if ($row['status'] == 'Pending') {
											echo 'selected';
										} else {
											echo 'disabled hidden';
										}
										?>>
										Pending
									</option>

									<option value="Under Investigation"
										<?php if ($row['status'] == 'Under Investigation') echo 'selected'; ?>>
										Under Investigation
									</option>

									<option value="Action Taken"
										<?php if ($row['status'] == 'Action Taken') echo 'selected'; ?>>
										Action Taken
									</option>

									<option value="Resolved"
										<?php if ($row['status'] == 'Resolved') echo 'selected'; ?>>
										Resolved
									</option>

									<?php if ($row['status'] == 'Pending'): ?>
										<option value="Rejected">Rejected</option>
									<?php endif; ?>

								</select>
							</div>

							<div class="mb-3">
								<label for="priority" class="form-label fw-bold">
									Priority
								</label>

								<select name="priority" id="priority" class="form-select form-select-lg">
									<option value="" <?php if ($row['priority'] == '') echo 'selected'; ?>>
										Not set
									</option>

									<option value="Low" <?php if ($row['priority'] == 'Low') echo 'selected'; ?>>
										Low
									</option>

									<option value="Medium" <?php if ($row['priority'] == 'Medium') echo 'selected'; ?>>
										Medium
									</option>

									<option value="High" <?php if ($row['priority'] == 'High') echo 'selected'; ?>>
										High
									</option>
								</select>
							</div>

							<div class="mb-4">
								<label for="deadline" class="form-label fw-bold">
									Deadline
								</label>

								<input
									type="date"
									name="deadline"
									id="deadline"
									class="form-control form-control-lg"
									min="<?php echo date('Y-m-d'); ?>"
									value="<?php echo htmlspecialchars($row['deadline'] ?? ''); ?>">
							</div>

							<div class="mb-4">
								<label for="officer_remarks" class="form-label fw-bold">
									Notes for the Resident
								</label>

								<textarea
									name="officer_remarks"
									id="officer_remarks"
									class="form-control form-control-lg"
									rows="3"
									maxlength="1000"
									placeholder="What was done, or why it was rejected"><?php echo htmlspecialchars($_POST['officer_remarks'] ?? $row['officer_remarks'] ?? ''); ?></textarea>

								<div class="form-text">
									Required if you reject the complaint. The resident will see this.
								</div>
							</div>

							<div class="mb-4">
								<label for="update_photos" class="form-label fw-bold">
									Add Photos or a Video (optional)
								</label>

								<input
									type="file"
									name="update_photos[]"
									id="update_photos"
									class="form-control form-control-lg"
									accept="image/jpeg,image/png,image/webp,video/*"
									multiple>

								<div class="form-text">
									Up to 3 files. Photos 5 MB each, videos
									<?php echo VIDEO_MAX_MB; ?> MB and
									<?php echo VIDEO_MAX_SECONDS; ?> seconds at most.
									The resident will see them.
								</div>

								<div class="preview-row" id="previewRow"></div>
							</div>

							<div class="d-flex flex-wrap gap-2">
								<button type="submit" name="update" class="btn btn-primary btn-lg">
									Update
								</button>

								<a href="complaints.php" class="btn btn-warning btn-lg">
									Cancel
								</a>
							</div>

						</fieldset>
					</form>
				</div>
			</div>

		</div>
	</div>

	<div class="lightbox" id="lightbox" hidden>
		<button type="button" class="lightbox-close" id="lightboxClose">
			Close
		</button>
		<img id="lightboxImg" alt="Photo of the problem">
	</div>

	<script>
		// Click a photo to see it big; click anywhere, press Close or Esc to go back.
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
				if (e.key === 'Escape') {
					box.hidden = true;
				}
			});
		})();

		// Show a small preview of each photo picked; click one to see it big.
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

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
		integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
		crossorigin="anonymous"></script>
</body>

</html>
