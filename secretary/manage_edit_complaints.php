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

// Check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'secretary') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

// The office this officer belongs to
$myDepartment = "Katarungang Pambarangay";

// Colors for each status
$badge = [
	'Pending' => 'bg-warning text-white',
	'Under Investigation' => 'bg-info text-white',
	'Action Taken' => 'bg-primary text-white',
	'Resolved' => 'bg-success text-white',
	'Rejected' => 'bg-danger text-white'
];

// Save the clicked complaint ID in the session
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

// Load the complaint
$select = $pdo->prepare("SELECT * FROM complaints WHERE ID = ?");
$select->execute([$id]);
$row = $select->fetch();

if (!$row) {
	header("location:manage_complaints.php");
	exit();
}

// Complaints of other departments: secretary can only assign an officer
$isOwnDept = ($row['department'] == $myDepartment);

/*
|--------------------------------------------------------------------------
| Assignment history logger
|--------------------------------------------------------------------------
*/
$logAssignment = function ($oldAssigned, $newAssigned) use ($pdo, $id, $row) {

	$oldID = (string) ($oldAssigned ?? '');
	$newID = (string) ($newAssigned ?? '');

	// Do not log if the assignment did not change
	if ($oldID === $newID) {
		return;
	}

	// Get officer name
	$getOfficerName = function ($officerID) use ($pdo) {

		if ($officerID === null || $officerID === '') {
			return null;
		}

		$query = $pdo->prepare("
			SELECT CONCAT(firstname, ' ', lastname)
			FROM accounts
			WHERE ID = ?
		");

		$query->execute([$officerID]);

		return $query->fetchColumn() ?: "Unknown Officer";
	};

	$oldName = $getOfficerName($oldAssigned);
	$newName = $getOfficerName($newAssigned);

	// Determine the action
	if ($oldAssigned === null || $oldAssigned === '') {
		$action = 'Officer assigned';
	} elseif ($newAssigned === null || $newAssigned === '') {
		$action = 'Officer unassigned';
	} else {
		$action = 'Officer reassigned';
	}

	// Get the person who made the change
	$actorQuery = $pdo->prepare("
		SELECT CONCAT(firstname, ' ', lastname), status
		FROM accounts
		WHERE ID = ?
	");

	$actorQuery->execute([$_SESSION['ID']]);
	$actor = $actorQuery->fetch(PDO::FETCH_NUM);

	$actorName = $actor[0] ?? 'Unknown';
	$actorRole = $actor[1] ?? 'Unknown';

	// Save assignment history
	$log = $pdo->prepare("
		INSERT INTO complaint_activity_log (
			complaint_id,
			reference_no,
			category,
			activity_type,
			action,
			old_value,
			new_value,
			actor_name,
			actor_role,
			happened_at
		)
		VALUES (?, ?, ?, 'assignment', ?, ?, ?, ?, ?, NOW())
	");

	$log->execute([
		$id,
		$row['reference_no'],
		$row['category'],
		$action,
		$oldName,
		$newName,
		$actorName,
		$actorRole
	]);
};

/*
|--------------------------------------------------------------------------
| Status history logger
|--------------------------------------------------------------------------
*/
$logStatusChange = function ($oldStatus, $newStatus) use ($pdo, $id, $row) {

	// Do not log if the status did not change
	if ($oldStatus === $newStatus) {
		return;
	}

	// Get the person who made the change
	$actorQuery = $pdo->prepare("
		SELECT CONCAT(firstname, ' ', lastname), status
		FROM accounts
		WHERE ID = ?
	");

	$actorQuery->execute([$_SESSION['ID']]);
	$actor = $actorQuery->fetch(PDO::FETCH_NUM);

	$actorName = $actor[0] ?? 'Unknown';
	$actorRole = $actor[1] ?? 'Unknown';

	// Save permanent status history
	$log = $pdo->prepare("
		INSERT INTO complaint_activity_log (
			complaint_id,
			reference_no,
			category,
			activity_type,
			action,
			old_value,
			new_value,
			actor_name,
			actor_role,
			happened_at
		)
		VALUES (?, ?, ?, 'change', 'Status changed', ?, ?, ?, ?, ?)
	");

	$log->execute([
		$id,
		$row['reference_no'],
		$row['category'],
		$oldStatus,
		$newStatus,
		$actorName,
		$actorRole,
		date("Y-m-d H:i:s")
	]);
};

$error = "";

$roleFor = [
	'Katarungang Pambarangay' => 'secretary',
	'Health and Sanitation'   => 'health_officer',
	'Environment'             => 'environment_officer'
];

// Officer workload limit
$maxOpen = 7;

$prep = $pdo->prepare("
	SELECT accounts.ID, accounts.firstname, accounts.lastname,
		(
			SELECT COUNT(*)
			FROM complaints
			WHERE complaints.assigned_to = accounts.ID
			AND complaints.status NOT IN ('Resolved', 'Rejected')
		) AS open_count
	FROM accounts
	WHERE accounts.status = ?
");

$prep->execute([$roleFor[$row['department']] ?? '']);
$officers = $prep->fetchAll();

// Closed complaint protection
$isClosed = (
	$row['status'] == 'Resolved' ||
	$row['status'] == 'Rejected'
);

$canEdit = !$isClosed;

// Save when Update is pressed
if ($canEdit && isset($_POST['update'])) {
	csrf_check();

	// Make sure the form belongs to the complaint opened in this tab
	if ((int) ($_POST['complaint_id'] ?? 0) !== $id) {
		header("location:manage_complaints.php");
		exit();
	}

	// Other departments: only officer assignment is allowed
	if (!$isOwnDept) {

		$assigned = $_POST['assigned_to'] ?? '';

		$assigned = in_array($assigned, array_column($officers, 'ID'))
			? (int) $assigned
			: null;

		foreach ($officers as $o) {

			if (
				$o['ID'] == $assigned &&
				$o['open_count'] >= $maxOpen &&
				$row['assigned_to'] != $assigned
			) {
				header("location:manage_edit_complaints.php");
				exit();
			}
		}

		$pdo->prepare("
			UPDATE complaints
			SET assigned_to = :a, last_update = NOW()
			WHERE ID = :id
		")->execute([
			':a' => $assigned,
			':id' => $id
		]);

		// Record assignment history
		$logAssignment($row['assigned_to'], $assigned);

		// [NOTIFICATIONS] added: tell the newly assigned officer (status is unchanged, so the resident gets nothing here)
		try { notify_complaint_update($pdo, $row, $row['status'], null, $assigned, 0); } catch (Throwable $notifError) { error_log($notifError->getMessage()); }

		unset($_SESSION['manage_id']);

		header("location:manage_complaints.php");
		exit();
	}

	$status = $_POST['status'] ?? '';
	$priority = $_POST['priority'] ?? '';

	// Empty priority means Not set
	if ($priority == '') {
		$priority = null;
	}

	// Empty or invalid deadline means Not set
	$deadline = $_POST['deadline'] ?? '';
	$deadlineDate = DateTime::createFromFormat('Y-m-d', $deadline);

	if (!$deadlineDate || $deadlineDate->format('Y-m-d') !== $deadline) {
		$deadline = null;
	}

	// Past dates are not allowed
	$pastDeadline = (
		$deadline != null &&
		$deadline < date("Y-m-d") &&
		$deadline != $row['deadline']
	);

	// Notes for the resident
	$remarks = trim($_POST['officer_remarks'] ?? '');
	$remarks = mb_substr($remarks, 0, 1000);

	if ($remarks == '') {
		$remarks = null;
	}

	// Allowed statuses and priorities
	$statuses = [
		'Pending',
		'Under Investigation',
		'Action Taken',
		'Resolved'
	];

	// Rejected is only allowed while Pending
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

		// First time it leaves Pending = responded
		if ($status != 'Pending' && $responded == '') {
			$responded = date("Y-m-d H:i:s");
		}

		// First time it becomes Resolved = resolved
		if ($status == 'Resolved' && $resolved == '') {
			$resolved = date("Y-m-d H:i:s");
		}

		// Own department = secretary herself
		$assigned = $_POST['assigned_to'] ?? '';

		$assigned = in_array($assigned, array_column($officers, 'ID'))
			? (int) $assigned
			: null;

		if (!isset($_POST['assigned_to'])) {
			$assigned = (int) $_SESSION['ID'];
		}

		// Save update photos
		$photoError = save_update_photos(
			$pdo,
			(int) $id,
			(int) $_SESSION['ID']
		);

		if ($photoError != '') {
			$error = $photoError;
		} else {

			try {

				$pdo->beginTransaction();

				$update = $pdo->prepare("
					UPDATE complaints SET
						status = :status,
						priority = :priority,
						deadline = :deadline,
						assigned_to = :assigned,
						officer_remarks = :remarks,
						date_responded = :responded,
						date_resolved = :resolved,
						last_update = NOW()
					WHERE ID = :id
				");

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

				// Record status history
				$logStatusChange($row['status'], $status);

				// Record assignment history
				$logAssignment($row['assigned_to'], $assigned);

				$pdo->commit();

				// [NOTIFICATIONS] added: tell the resident what changed, and a newly assigned officer. Placed after commit() so nobody is notified about an update that was rolled back.
				try { notify_complaint_update($pdo, $row, $status, $remarks, $assigned, count(array_filter((array) ($_FILES['update_photos']['error'] ?? []), function ($e) { return $e == UPLOAD_ERR_OK; }))); } catch (Throwable $notifError) { error_log($notifError->getMessage()); }

				unset($_SESSION['manage_id']);

				header("location:manage_complaints.php");
				exit();

			} catch (Throwable $e) {

				if ($pdo->inTransaction()) {
					$pdo->rollBack();
				}

				$error = "Unable to update the complaint. Please try again.";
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

<body>

	<?php
	$pageWidth = 'wide';
	require_once "sidebar.php";
	?>

	<div class="container-fluid p-4">

		<h1>Update Complaint Status</h1>

		<?php if ($error != ''): ?>
			<div class="alert alert-danger fs-5">
				<?php echo htmlspecialchars($error); ?>
			</div>
		<?php endif; ?>

		<div class="row">

			<!-- Complaint Details -->
			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 update-details-card">

					<div class="details-header">
						<h3><?php echo htmlspecialchars($row['category']); ?></h3>

						<span class="badge fs-6 <?php echo $badge[$row['status']] ?? 'bg-secondary'; ?>">
							<?php echo htmlspecialchars($row['status']); ?>
						</span>
					</div>

					<div class="details-layout">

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
										playsinline>
									</video>

									<p class="small mb-0">
										Tap play to watch the video.
									</p>

								<?php else: ?>

									<a
										href="../photo.php?id=<?php echo (int) $row['ID']; ?>"
										class="photo-link"
										title="Click to see it bigger">

										<img
											src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
											alt="Photo of the problem"
											loading="lazy">
									</a>

									<p class="small mb-0">
										Click the photo to see it bigger.
									</p>

								<?php endif; ?>

							</div>

						<?php endif; ?>

						<div class="details-text">

							<p>
								<strong>Reference No.:</strong>
								<?php echo htmlspecialchars($row['reference_no']); ?>
							</p>

							<p>
								<strong>Department:</strong>
								<?php echo htmlspecialchars($row['department']); ?>
							</p>

							<p>
								<strong>Address:</strong>
								<?php echo htmlspecialchars($row['street'] . ', ' . $row['barangay']); ?>
							</p>

							<div class="details-description">
								<strong>Description</strong>
								<p><?php echo htmlspecialchars($row['description']); ?></p>
							</div>

						</div>
					</div>
				</div>
			</div>

			<!-- Update Form -->
			<div class="col-12 mb-4">
				<div class="card shadow-sm p-3 h-100">

					<h4 class="mb-3">Update</h4>

					<form method="post" enctype="multipart/form-data">

						<?php echo csrf_field(); ?>

						<input
							type="hidden"
							name="complaint_id"
							value="<?php echo (int) $id; ?>">

						<?php if (!$canEdit): ?>

							<div class="alert alert-warning">
								This complaint is closed. Only the captain can reopen it.
							</div>

						<?php endif; ?>

						<?php if (!$isOwnDept): ?>

							<div class="alert alert-info">
								This complaint belongs to
								<?php echo htmlspecialchars($row['department']); ?>.
								You can only assign an officer.
							</div>

						<?php endif; ?>

						<fieldset <?php echo $canEdit ? '' : 'disabled'; ?>>

							<!-- Own Department: Full Editing -->
							<?php if ($isOwnDept): ?>

								<div class="mb-3">
									<label for="status" class="form-label fw-bold">
										Status
									</label>

									<select name="status" id="status" class="form-select form-select-lg">

										<?php if ($row['status'] == 'Pending'): ?>

											<option value="Pending" selected>Pending</option>
											<option value="Under Investigation">Under Investigation</option>
											<option value="Action Taken">Action Taken</option>
											<option value="Resolved">Resolved</option>
											<option value="Rejected">Rejected</option>

										<?php else: ?>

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

										<?php endif; ?>

									</select>
								</div>

								<div class="mb-3">
									<label for="priority" class="form-label fw-bold">
										Priority
									</label>

									<select name="priority" id="priority" class="form-select form-select-lg">

										<option value=""
											<?php if ($row['priority'] == '') echo 'selected'; ?>>
											Not set
										</option>

										<option value="Low"
											<?php if ($row['priority'] == 'Low') echo 'selected'; ?>>
											Low
										</option>

										<option value="Medium"
											<?php if ($row['priority'] == 'Medium') echo 'selected'; ?>>
											Medium
										</option>

										<option value="High"
											<?php if ($row['priority'] == 'High') echo 'selected'; ?>>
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

							<?php endif; ?>

							<!-- Other Departments: Assignment Only -->
							<?php if (!$isOwnDept): ?>

								<div class="mb-3">
									<label for="assigned_to" class="form-label fw-bold">
										Assigned To
									</label>

									<select name="assigned_to" id="assigned_to" class="form-select form-select-lg">

										<option value="">Not assigned</option>

										<?php foreach ($officers as $o): ?>

											<?php
											$isBusy = (
												$o['open_count'] >= $maxOpen &&
												$row['assigned_to'] != $o['ID']
											);
											?>

											<option
												value="<?php echo (int) $o['ID']; ?>"
												<?php if ($row['assigned_to'] == $o['ID']) echo 'selected'; ?>
												<?php if ($isBusy) echo 'disabled'; ?>>

												<?php
												echo htmlspecialchars(
													$o['firstname'] . ' ' . $o['lastname']
												);
												?>

												<?php if ($isBusy) echo ' (BUSY)'; ?>

											</option>

										<?php endforeach; ?>

									</select>
								</div>

							<?php endif; ?>

							<!-- Own Department: Resident Remarks and Photos -->
							<?php if ($isOwnDept): ?>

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

							<?php endif; ?>

							<!-- Buttons -->
							<div class="d-flex flex-wrap gap-2">

								<button
									type="submit"
									name="update"
									class="btn btn-primary btn-lg">
									Update
								</button>

								<a
									href="manage_complaints.php?department=<?php echo urlencode($row['department']); ?>"
									class="btn btn-warning btn-lg">
									Cancel
								</a>

							</div>

						</fieldset>

					</form>

				</div>
			</div>

		</div>
	</div>

	<!-- Photo Lightbox -->
	<div class="lightbox" id="lightbox" hidden>

		<button
			type="button"
			class="lightbox-close"
			id="lightboxClose">
			Close
		</button>

		<img id="lightboxImg" alt="Photo of the problem">

	</div>

	<script>

		// Click a photo to see it bigger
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

		// Preview selected photos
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
