<?php
session_start();
require_once "../dbconn.php";
require_once "../update_photos.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

// the resident's complaints (with feedback id, if feedback was already sent)
$sql = "SELECT complaints.*, feedback.ID AS feedback_id, feedback.resolution_status AS feedback_result,
			IF(complaints.last_update >= DATE_SUB(NOW(), INTERVAL 7 DAY), complaints.last_update, NULL) AS recent_stamp
		FROM complaints
		LEFT JOIN feedback ON feedback.complaint_id = complaints.ID
		WHERE complaints.acc_id = ?
		ORDER BY recent_stamp DESC, complaints.ID DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['ID']]);
$complaints = $stmt->fetchAll();

$updatePhotos = get_update_photos($pdo, array_column($complaints, 'ID'));

$ongoing = [];
$finished = [];

foreach ($complaints as $c) {
	$isFinished = $c['status'] == 'Rejected'
		|| ($c['status'] == 'Resolved' && $c['feedback_id'] && $c['feedback_result'] != 'no');

	if ($isFinished) {
		$finished[] = $c;
	} else {
		$ongoing[] = $c;
	}
}

$tab = (($_GET['tab'] ?? '') == 'finished') ? 'finished' : 'ongoing';
$shown = ($tab == 'finished') ? $finished : $ongoing;

$statusClass = [
	'Pending' => 'st-pending',
	'Under Investigation' => 'st-investigating',
	'Action Taken' => 'st-action',
	'Resolved' => 'st-resolved',
	'Rejected' => 'st-rejected'
];

$badgeColors = [
	'Service Advisory' => 'bg-danger',
	'Public Announcement' => 'bg-primary',
	'Community Update' => 'bg-success'
];

// latest announcements (small preview, the full list is on the Announcements page)
$prep = $pdo->prepare("SELECT * FROM announcements ORDER BY ID DESC LIMIT 3");
$prep->execute();
$announcements = $prep->fetchAll();
?>

<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Barangay Camp 7: Service Monitoring System</title>

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/user.css?">
</head>

<body class="page-complaints">

	<?php
	$active = 'complaints';
	include "side_start.php";
	?>

	<div class="content">

		<!-- complaints -->
		<div class="complaints-wrap">

			<h1>My Complaints</h1>

			<?php if (isset($_SESSION['success'])): ?>
				<p style="color: green; font-size: 1.15rem;">
					<strong><?php echo htmlspecialchars($_SESSION['success']); ?></strong>
				</p>
				<?php unset($_SESSION['success']); ?>
			<?php endif; ?>

			<div class="tab-row">
				<a href="index.php" class="tab-btn <?php echo $tab == 'ongoing' ? 'active' : ''; ?>">
					Ongoing (<?php echo count($ongoing); ?>)
				</a>

				<a href="index.php?tab=finished" class="tab-btn <?php echo $tab == 'finished' ? 'active' : ''; ?>">
					Finished (<?php echo count($finished); ?>)
				</a>
			</div>

			<?php if (count($shown) == 0): ?>

				<?php if ($tab == 'finished'): ?>
					<p style="font-size: 1.2rem;">No finished complaints yet.</p>
				<?php else: ?>
					<p style="font-size: 1.2rem;">No ongoing complaints. Press the button below to send one.</p>
					<a href="choose_category.php" class="act-btn fb-btn empty-file-btn">+ File a Complaint</a>
				<?php endif; ?>

			<?php endif; ?>

			<?php foreach ($shown as $row): ?>

				<?php
				// the newest photo an officer added
				$latestPhoto = null;

				foreach ($updatePhotos[$row['ID']] ?? [] as $p) {
					if ($latestPhoto === null || $p['ID'] > $latestPhoto['ID']) {
						$latestPhoto = $p;
					}
				}

				$hasUpdate = !empty($row['officer_remarks']) || $latestPhoto !== null;
				$isRecent = $row['recent_stamp'] !== null;
				?>

				<div class="complaint-card">

					<div class="cc-top">
						<h3 class="cc-title">
							<?php echo htmlspecialchars($row['category']); ?>
						</h3>

						<span class="status <?php echo $statusClass[$row['status']] ?? 'st-action'; ?>">
							<?php echo htmlspecialchars($row['status']); ?>
						</span>
					</div>

					<div class="cc-body">

						<div class="cc-info">

							<?php if ($row['photo_path'] != ''): ?>

								<?php
								$isVideo = in_array(
									strtolower(pathinfo($row['photo_path'], PATHINFO_EXTENSION)),
									['mp4', 'mov', 'webm']
								);
								?>

								<div class="cc-side">

									<?php if ($isVideo): ?>

										<video src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
											class="cc-photo"
											controls
											preload="metadata"
											playsinline></video>

										<p class="cc-photo-note">Tap play to watch the video.</p>

									<?php else: ?>

										<img src="../photo.php?id=<?php echo (int) $row['ID']; ?>"
											alt="Photo of the complaint"
											class="cc-photo zoomable">

										<p class="cc-photo-note">Tap the photo to see it bigger.</p>

									<?php endif; ?>

								</div>

							<?php endif; ?>

							<div class="cc-details">

								<p class="cc-meta">
									Place: <?php echo htmlspecialchars($row['street']); ?>

									<?php if ($row['landmark'] != ''): ?>
										(<?php echo htmlspecialchars((stripos(ltrim($row['landmark']), 'near ') === 0 ? '' : 'near ') . ltrim($row['landmark'])); /* [CHANGED] no "near near" when the resident already typed "near" */ ?>)
									<?php endif; ?>

									<br>
									Date: <?php echo date("M d, Y", strtotime($row['date_submitted'])); ?>
								</p>

								<p class="cc-ref">
									Reference No.: <?php echo htmlspecialchars($row['reference_no']); ?>
								</p>

								<p class="cc-desc">
									<?php echo htmlspecialchars($row['description']); ?>
								</p>

							</div>

						</div>

					</div>
					<!-- end cc-body -->


					<!-- COMPLAINT ACTIONS -->
					<div class="cc-actions">

						<?php if ($row['status'] == 'Pending'): ?>

							<div class="complaint-actions">
								<form method="post" action="edit_complain.php">
									<?php echo csrf_field(); ?>
									<input type="hidden" name="edit_id" value="<?php echo (int) $row['ID']; ?>">
									<button type="submit" class="act-btn">Edit</button>
								</form>

								<form method="post" action="delete_complain.php"
									onsubmit="return confirm('Are you sure you want to delete this complaint? This cannot be undone.');">
									<?php echo csrf_field(); ?>
									<input type="hidden" name="delete_id" value="<?php echo (int) $row['ID']; ?>">
									<button type="submit" class="del-btn">Delete</button>
								</form>
							</div>

						<?php elseif ($row['status'] == 'Under Investigation' || $row['status'] == 'Action Taken'): ?>

							<div class="wait-actions">
								<?php if ($hasUpdate): ?>
									<button type="button"
										class="act-btn updates-btn"
										data-target="updates-<?php echo (int) $row['ID']; ?>"
										aria-expanded="false">
										Updates<?php if ($isRecent): ?>
										<span class="new-tag" data-seen-key="<?php echo (int) $row['ID'] . '-' . strtotime((string) $row['last_update']); ?>">New</span><?php /* [CHANGED] data-seen-key: which update this is, so "New" stays gone after it was opened */ ?>
									<?php endif; ?>
									</button>
								<?php endif; ?>
								<span class="wait">We are working on it. Please wait for updates.</span>
							</div>
						<?php elseif ($row['status'] == 'Resolved'): ?>

							<div class="wait-actions">

								<?php if ($hasUpdate): ?>

									<button type="button"
										class="act-btn updates-btn"
										data-target="updates-<?php echo (int) $row['ID']; ?>"
										aria-expanded="false">

										View Officer's Update<?php if ($isRecent): ?>
										<span class="new-tag" data-seen-key="<?php echo (int) $row['ID'] . '-' . strtotime((string) $row['last_update']); ?>">New</span><?php /* [CHANGED] data-seen-key: which update this is, so "New" stays gone after it was opened */ ?>
									<?php endif; ?>

									</button>

								<?php endif; ?>


								<?php if ($row['feedback_id'] && $row['feedback_result'] != 'no'): ?>

									<span class="wait">Feedback sent. Thank you!</span>

								<?php else: ?>

									<a href="user_feedback.php?id=<?php echo (int) $row['ID']; ?>"
										class="act-btn fb-btn">

										<?php echo $row['feedback_id'] ? 'Give Feedback Again' : 'Give Feedback'; ?>

									</a>

								<?php endif; ?>

							</div>


						<?php elseif ($row['status'] == 'Rejected'): ?>

							<?php if ($hasUpdate): ?>

								<button type="button"
									class="act-btn updates-btn"
									data-target="updates-<?php echo (int) $row['ID']; ?>"
									aria-expanded="false">

									View Rejection Details

								</button>

							<?php endif; ?>


						<?php endif; ?>

					</div>
					<!-- END COMPLAINT ACTIONS -->


					<!-- OFFICER UPDATES -->
					<?php if ($hasUpdate): ?>

						<div class="cc-updates"
							id="updates-<?php echo (int) $row['ID']; ?>"
							hidden>

							<h2>Update:</h2>

							<div class="update-info">

								<div class="update-photo">

									<?php if ($latestPhoto !== null): ?>

										<?php
										$updateIsVideo = in_array(
											strtolower(pathinfo($latestPhoto['photo_path'], PATHINFO_EXTENSION)),
											['mp4', 'mov', 'webm']
										);
										?>

										<?php if ($updateIsVideo): ?>

											<video src="../photo.php?update=<?php echo (int) $latestPhoto['ID']; ?>"
												class="cc-photo"
												controls
												preload="metadata"
												playsinline></video>

										<?php else: ?>

											<a href="../photo.php?update=<?php echo (int) $latestPhoto['ID']; ?>"
												class="zoom-link">

												<img src="../photo.php?update=<?php echo (int) $latestPhoto['ID']; ?>"
													alt="Photo from the barangay"
													class="cc-photo"
													loading="lazy">

											</a>

										<?php endif; ?>

									<?php endif; ?>

								</div>


								<div class="update-details">

									<?php if (!empty($row['last_update'])): ?>

										<p class="cc-ref">
											Last update:
											<?php echo date("M d, Y", strtotime($row['last_update'])); ?>
										</p>

									<?php endif; ?>


									<?php if (!empty($row['officer_remarks'])): ?>

										<p class="cc-meta">

											<strong>
												<?php echo $row['status'] == 'Rejected'
													? 'Reason for rejection:'
													: 'Note from the barangay:'; ?>
											</strong>

											<br>

											<?php echo nl2br(htmlspecialchars($row['officer_remarks'])); ?>

										</p>

									<?php endif; ?>

								</div>

							</div>

						</div>

					<?php endif; ?>
					<!-- END OFFICER UPDATES -->

				</div>

			<?php endforeach; ?>

		</div>


		<!-- LATEST ANNOUNCEMENTS -->
		<div class="ann-side">

			<h1>Announcements</h1>

			<?php if (count($announcements) == 0): ?>
				<p>No announcements yet.</p>
			<?php endif; ?>

			<?php foreach ($announcements as $a): ?>

				<div class="ann-card">

					<span class="badge <?php echo $badgeColors[$a['type']] ?? 'bg-secondary'; ?>">
						<?php echo htmlspecialchars($a['type']); ?>
					</span>

					<h3><?php echo htmlspecialchars($a['title']); ?></h3>

					<small>
						<?php echo date("M d, Y", strtotime($a['date_posted'])); ?>
					</small>

					<p><?php echo htmlspecialchars($a['message']); ?></p>

					<a href="announcements.php#a<?php echo $a['ID']; ?>" class="ann-link">
						Click to view
					</a>

				</div>

			<?php endforeach; ?>

		</div>

	</div>


	<!-- PHOTO LIGHTBOX -->
	<div id="lightbox">
		<button type="button" class="lb-close">Close</button>
		<img alt="Enlarged photo">
	</div>


	<script>
		(function() {

			var lb = document.getElementById('lightbox');
			var lbImg = lb.querySelector('img');

			function openPhoto(src) {
				lbImg.src = src;
				lb.classList.add('open');
			}

			document.querySelectorAll('.zoomable').forEach(function(img) {
				img.addEventListener('click', function() {
					openPhoto(img.src);
				});
			});

			document.querySelectorAll('.zoom-link').forEach(function(a) {
				a.addEventListener('click', function(e) {
					e.preventDefault();
					openPhoto(a.querySelector('img').src);
				});
			});

			lb.addEventListener('click', function(e) {
				if (e.target !== lbImg) {
					lb.classList.remove('open');
				}
			});

			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') {
					lb.classList.remove('open');
				}
			});

		})();


		// [CHANGED] hide "New" on updates the resident already opened (a newer update gets a new key, so it shows "New" again)
		try {
			var seenList = JSON.parse(localStorage.getItem('seenUpdates') || '[]');
			document.querySelectorAll('.new-tag[data-seen-key]').forEach(function(tag) {
				if (seenList.indexOf(tag.getAttribute('data-seen-key')) !== -1) {
					tag.remove();
				}
			});
		} catch (e) { }

		// Toggle officer updates
		document.querySelectorAll('.updates-btn').forEach(function(btn) {

			btn.addEventListener('click', function() {

				var panel = document.getElementById(btn.dataset.target);
				var opening = panel.hidden;

				panel.hidden = !opening;

				btn.setAttribute('aria-expanded', opening ? 'true' : 'false');

				// Remove NEW label when updates are viewed
				var newTag = btn.querySelector('.new-tag');

				if (newTag) {
					// [CHANGED] remember it in this browser, so "New" doesn't come back after a reload (e.g. opening the bell notification)
					try {
						var seenUpdates = JSON.parse(localStorage.getItem('seenUpdates') || '[]');
						seenUpdates.push(newTag.getAttribute('data-seen-key'));
						localStorage.setItem('seenUpdates', JSON.stringify(seenUpdates.slice(-300)));
					} catch (e) { }
					newTag.remove();
				}

			});

		});
	</script>

	<?php include "side_end.php"; ?>

</body>

</html>