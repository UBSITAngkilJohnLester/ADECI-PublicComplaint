<?php
session_start();
require_once "../dbconn.php";
<<<<<<< HEAD
require_once "../cleanup.php";
=======
require_once "../update_photos.php";
require_once "../csrf.php";
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'user') {
	session_destroy();
	header("location:../index.php");
	exit();
}

<<<<<<< HEAD
deleteOldComplaints($pdo);

$sql = "SELECT * FROM complaints WHERE acc_id = ? ORDER BY ID DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['ID']]);
$complaints = $stmt->fetchAll();

$sql = "SELECT complaints.*, feedback.ID AS feedback_id,
			((complaints.status = 'Rejected' AND complaints.closed_at < NOW() - INTERVAL 7 DAY)
			OR (complaints.status = 'Resolved' AND complaints.closed_at < NOW() - INTERVAL 30 DAY)) AS is_old
=======
// the resident's complaints (with feedback id, if feedback was already sent)
$sql = "SELECT complaints.*, feedback.ID AS feedback_id, feedback.resolution_status AS feedback_result,
			IF(complaints.last_update >= DATE_SUB(NOW(), INTERVAL 7 DAY), complaints.last_update, NULL) AS recent_stamp
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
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

$showAll = isset($_GET['show']) && $_GET['show'] == 'all';
$visible = [];
foreach ($complaints as $c) {
	if ($showAll || !$c['is_old']) {
		$visible[] = $c;
	}
}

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
	<style>
		/* complaints in the middle, small announcements on the right */
		.content {
			display: flex;
			gap: 1.75rem;
			align-items: flex-start;
			max-width: 1100px;
			margin: 0 auto;
		}

		.complaints-wrap {
			flex: 1 1 0;
			min-width: 0;
		}

		.complaints-wrap h1 {
			text-align: center;
		}

		.ann-side {
			flex: 0 0 300px;
		}

		.ann-side h2 {
			font-size: 1.2rem;
		}

		/* narrower screens: announcements go under the complaints */
		@media (max-width: 1279px) {
			.content {
				flex-direction: column;
				align-items: stretch;
				max-width: 820px;
			}

			.ann-side {
				flex-basis: auto;
				width: 100%;
			}
		}

		/* ---------- buttons ---------- */
		.act-btn {
			display: inline-block;
			box-sizing: border-box;
			font-size: 1.15rem;
			font-weight: 700;
			line-height: 1.2;
			padding: .55rem 1.4rem;
			border: 2px solid #0b2a5b;
			border-radius: .5rem;
			background: #0b2a5b;
			color: #fff;
			text-decoration: none;
			cursor: pointer;
		}

		.act-btn:hover {
			background: #fff;
			color: #0b2a5b;
		}

		.act-btn.fb-btn {
			background: #f1b600;
			border-color: #f1b600;
			color: #1a1a1a;
		}

		.act-btn.fb-btn:hover {
			background: #fff;
			color: #1a1a1a;
		}

		/* smaller, plain delete so it is not tapped by mistake */
		.del-btn {
			display: inline-block;
			box-sizing: border-box;
			font-size: 1rem;
			line-height: 1.2;
			padding: .4rem 1rem;
			border: 2px solid #b3261e;
			border-radius: .5rem;
			background: #fff;
			color: #b3261e;
			text-decoration: none;
			margin-left: 1.25rem;
		}

		.del-btn:hover {
			background: #b3261e;
			color: #fff;
		}

		/* ---------- complaint cards ---------- */
		.complaint-card {
			background: #fff;
			border: 1px solid #d9d2c0;
			border-left: 6px solid #0b2a5b;
			border-radius: .6rem;
			padding: 1.1rem 1.25rem;
			margin-bottom: 1rem;
			box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
		}

		.cc-top {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 1rem;
			flex-wrap: wrap;
		}

		.cc-title {
			margin: 0;
			font-size: 1.4rem;
		}

		.cc-desc {
			font-size: 1.2rem;
			margin: .6rem 0;
		}

		.cc-meta {
			font-size: 1.05rem;
			margin: 0 0 .25rem;
			color: #333;
		}

		.cc-ref {
			font-size: .95rem;
			color: #666;
			margin: 0 0 .75rem;
		}

		.cc-photo {
			display: block;
			width: 100%;
			max-width: 100%;
			cursor: zoom-in;
			height: auto;
			border: 2px solid #d9d2c0;
			border-radius: .5rem;
			margin: 0 0 .5rem;
		}

		.cc-photo-note {
			font-size: .95rem;
			color: #666;
			margin: 0 0 .9rem;
		}

		.cc-actions {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
		}

		.cc-actions form {
			display: inline-block;
			margin: 0;
		}

		.wait {
			font-size: 1.1rem;
			color: #555;
		}

		/* status label: color + words */
		.status {
			display: inline-block;
			font-size: 1.05rem;
			font-weight: 700;
			padding: .3rem .9rem;
			border-radius: 2rem;
		}

		.st-pending {
			background: #f1b600;
			color: #222;
		}

		.st-investigating {
			background: #7cc4e8;
			color: #06304a;
		}

		.st-action {
			background: #5b6b86;
			color: #fff;
		}

		.st-resolved {
			background: #2e7d4f;
			color: #fff;
		}

		.st-rejected {
			background: #b3261e;
			color: #fff;
		}

		/* ---------- small announcement cards ---------- */
		.ann-card {
			background: #fff;
			border: 1px solid #d9d2c0;
			border-radius: .5rem;
			padding: .7rem .85rem;
			margin-bottom: .7rem;
		}

		.ann-card h3 {
			margin: .3rem 0 0;
			font-size: 1.05rem;
		}

		.ann-card small {
			font-size: .8rem;
			color: #666;
		}

		.ann-link {
			display: inline-block;
			margin-top: .6rem;
			font-size: .9rem;
			font-weight: 700;
			padding: .3rem .8rem;
			border: 2px solid #0b2a5b;
			border-radius: .4rem;
			background: #fff;
			color: #0b2a5b;
			text-decoration: none;
		}

		.ann-link:hover {
			background: #0b2a5b;
			color: #fff;
		}

		.ann-card p {
			font-size: .95rem;
			margin: .35rem 0 0;
			display: -webkit-box;
			-webkit-line-clamp: 3;
			-webkit-box-orient: vertical;
			overflow: hidden;
		}

		.tab-row {
			display: flex;
			gap: .75rem;
			margin-bottom: 1rem;
			flex-wrap: wrap;
		}

		/* mobile-only quick button (sidebar is hidden on small screens) */
		.mobile-file-btn {
			display: none;
			text-align: center;
			margin-bottom: 1rem;
		}

		@media (max-width: 991px) {
			.mobile-file-btn {
				display: block;
			}

			.empty-file-btn {
				display: none;
			}
		}

		.tab-btn {
			font-size: 1.15rem;
			font-weight: 700;
			padding: .5rem 1.25rem;
			border: 2px solid #0b2a5b;
			border-radius: .5rem;
			background: #fff;
			color: #0b2a5b;
			text-decoration: none;
		}

		.tab-btn.active {
			background: #0b2a5b;
			color: #fff;
		}

		.cc-update-photos {
			display: flex;
			flex-wrap: wrap;
			gap: .5rem;
			margin-bottom: .9rem;
		}

		.cc-update-photos img {
			width: 160px;
			max-width: 100%;
			height: auto;
			border: 2px solid #d9d2c0;
			border-radius: .5rem;
		}

		/* ---------- text on the left, photo on the right ---------- */
		.cc-body {
			display: flex;
			gap: 1.25rem;
			align-items: flex-start;
		}

		.cc-info {
			flex: 1 1 0;
			min-width: 0;
		}

		.cc-side {
			flex: 0 0 300px;
			max-width: 300px;
		}

		.cc-update-photos img {
			cursor: zoom-in;
		}

		.cc-side .cc-update-photos {
			flex-direction: column;
		}

		.cc-side .cc-update-photos a {
			display: block;
		}

		.cc-side .cc-update-photos img {
			width: 100%;
			display: block;
		}

		.cc-side {
			margin-top: .5rem;
		}

		@media (max-width: 700px) {
			.cc-body {
				flex-direction: column;
			}

			.cc-side {
				flex-basis: auto;
				max-width: 100%;
				width: 100%;
			}
		}

		/* ---------- same-page photo viewer ---------- */
		#lightbox {
			display: none;
			position: fixed;
			inset: 0;
			background: rgba(0, 0, 0, .85);
			z-index: 9999;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			gap: 1rem;
			padding: 1rem;
			cursor: zoom-out;
		}

		#lightbox.open {
			display: flex;
		}

		#lightbox img {
			max-width: 92vw;
			max-height: 80vh;
			border: 3px solid #fff;
			border-radius: .3rem;
			cursor: default;
		}

		#lightbox .lb-close {
			font-size: 1.15rem;
			font-weight: 700;
			line-height: 1.2;
			padding: .55rem 1.4rem;
			border: 2px solid #f1b600;
			border-radius: .5rem;
			background: #f1b600;
			color: #1a1a1a;
			cursor: pointer;
		}

		#lightbox .lb-close:hover {
			background: #0b2a5b;
			border-color: #0b2a5b;
			color: #fff;
		}

		.updates-btn {
			margin-right: .75rem;
		}

		.updates-btn[aria-expanded="true"] {
			background: #fff;
			color: #0b2a5b;
		}

		.new-tag {
			display: inline-block;
			margin-left: .4rem;
			padding: .1rem .5rem;
			font-size: .85rem;
			background: #f1b600;
			color: #1a1a1a;
			border-radius: 1rem;
		}

		.cc-updates {
			margin-top: 1rem;
			padding: .9rem 1rem;
			background: #f8f6f0;
			border-left: 5px solid #f1b600;
			border-radius: .4rem;
		}

		.cc-updates[hidden] {
			display: none;
		}

		.cc-updates .cc-photo {
			max-width: 360px;
		}

		.cc-actions button.del-btn {
			background: #b3261e;
			color: white;
			border: 2px solid #b3261e;
			padding: .4rem 1rem;
			font-size: 1rem;
			font-weight: 400;
			margin-left: 1.25rem;
		}

		.cc-actions button.del-btn:hover {
			background: #fff;
			color: #b3261e;
			border-color: #b3261e;
			box-shadow: none;
		}
	</style>
</head>

<body>
	<?php $active = 'complaints';
	include "side_start.php"; ?>
	<div class="content">

		<!-- complaints -->
		<div class="complaints-wrap">
			<h1>My Complaints</h1>

			<?php if (isset($_SESSION['success'])): ?>
				<p style="color: green; font-size: 1.15rem;"><strong><?php echo htmlspecialchars($_SESSION['success']); ?></strong></p>
				<?php unset($_SESSION['success']); ?>
			<?php endif; ?>

			<a href="choose_category.php" class="act-btn fb-btn mobile-file-btn">+ File a Complaint</a>

			<div class="tab-row">
				<a href="index.php" class="tab-btn <?php echo $tab == 'ongoing' ? 'active' : ''; ?>">Ongoing (<?php echo count($ongoing); ?>)</a>
				<a href="index.php?tab=finished" class="tab-btn <?php echo $tab == 'finished' ? 'active' : ''; ?>">Finished (<?php echo count($finished); ?>)</a>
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
						<h3 class="cc-title"><?php echo htmlspecialchars($row['category']); ?></h3>
						<span class="status <?php echo $statusClass[$row['status']] ?? 'st-action'; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
					</div>

					<div class="cc-body">
						<div class="cc-info">
							<p class="cc-desc"><?php echo htmlspecialchars($row['description']); ?></p>

							<p class="cc-meta">
								Place: <?php echo htmlspecialchars($row['street']); ?>
								<?php if ($row['landmark'] != ''): ?>
									(near <?php echo htmlspecialchars($row['landmark']); ?>)
								<?php endif; ?>
								<br>Date: <?php echo date("M d, Y", strtotime($row['date_submitted'])); ?>
							</p>
							<p class="cc-ref">Reference No.: <?php echo htmlspecialchars($row['reference_no']); ?></p>
							<div class="cc-actions">
								<?php if ($hasUpdate): ?>
									<button type="button" class="act-btn updates-btn" data-target="updates-<?php echo (int) $row['ID']; ?>" aria-expanded="false">
										Updates<?php if ($isRecent): ?> <span class="new-tag">New</span><?php endif; ?>
									</button>
								<?php endif; ?>

								<?php if ($row['status'] == 'Pending'): ?>
									<form method="post" action="edit_complain.php">
										<?php echo csrf_field(); ?>
										<input type="hidden" name="edit_id" value="<?php echo $row['ID']; ?>">
										<button type="submit" class="act-btn">Edit</button>
									</form>
									<form method="post" action="delete_complain.php" onsubmit="return confirm('Are you sure you want to delete this complaint? This cannot be undone.');">
										<?php echo csrf_field(); ?>
										<input type="hidden" name="delete_id" value="<?php echo (int) $row['ID']; ?>">
										<button type="submit" class="del-btn">Delete</button>
									</form>
								<?php elseif ($row['status'] == 'Under Investigation' || $row['status'] == 'Action Taken'): ?>
									<span class="wait">We are working on it. Please wait for updates.</span>
								<?php elseif ($row['feedback_id'] && !($row['status'] == 'Resolved' && $row['feedback_result'] == 'no')): ?>
									<span class="wait">Feedback sent. Thank you!</span>
								<?php elseif ($row['status'] == 'Resolved'): ?>
									<a href="user_feedback.php?id=<?php echo $row['ID']; ?>" class="act-btn fb-btn"><?php echo $row['feedback_id'] ? 'Give Feedback Again' : 'Give Feedback'; ?></a>
								<?php endif; ?>
							</div>
							<?php if ($hasUpdate): ?>
								<div class="cc-updates" id="updates-<?php echo (int) $row['ID']; ?>" hidden>
									<?php if (!empty($row['last_update'])): ?>
										<p class="cc-ref">Last update: <?php echo date("M d, Y", strtotime($row['last_update'])); ?></p>
									<?php endif; ?>
									<?php if (!empty($row['officer_remarks'])): ?>
										<p class="cc-meta">
											<strong><?php echo $row['status'] == 'Rejected' ? 'Reason for rejection:' : 'Note from the barangay:'; ?></strong><br>
											<?php echo nl2br(htmlspecialchars($row['officer_remarks'])); ?>
										</p>
									<?php endif; ?>
									<?php if ($latestPhoto !== null): ?>
										<a href="../photo.php?update=<?php echo (int) $latestPhoto['ID']; ?>" class="zoom-link">
											<img src="../photo.php?update=<?php echo (int) $latestPhoto['ID']; ?>" alt="Photo from the barangay" class="cc-photo" loading="lazy">
										</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
						<!-- end cc-info -->
						<?php if ($row['photo_path'] != ''): ?>
							<div class="cc-side">
								<img src="../photo.php?id=<?php echo (int) $row['ID']; ?>" alt="Photo of the complaint" class="cc-photo zoomable">
								<p class="cc-photo-note">Tap the photo to see it bigger.</p>
							</div>
						<?php endif; ?>
					</div>
					<!-- end cc-body -->
				</div>
			<?php endforeach; ?>
		</div>

		<!-- latest announcements (small) -->
		<div class="ann-side">
			<h2>Announcements</h2>
			<?php if (count($announcements) == 0): ?>
				<p>No announcements yet.</p>
			<?php endif; ?>
			<?php foreach ($announcements as $a): ?>
				<div class="ann-card">
					<span class="badge <?php echo $badgeColors[$a['type']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($a['type']); ?></span>
					<h3><?php echo htmlspecialchars($a['title']); ?></h3>
					<small><?php echo date("M d, Y", strtotime($a['date_posted'])); ?></small>
					<p><?php echo htmlspecialchars($a['message']); ?></p>
					<a href="announcements.php#a<?php echo $a['ID']; ?>" class="ann-link">Click to view</a>
				</div>
			<?php endforeach; ?>
		</div>

	</div>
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
				if (e.target !== lbImg) lb.classList.remove('open');
			});
			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') lb.classList.remove('open');
			});
		})();

<<<<<<< HEAD
	<h2>My Complaints</h2>

	<?php if (isset($_SESSION['success'])): ?>
		<p style="color: green;"><strong><?php echo htmlspecialchars($_SESSION['success']); ?></strong></p>
		<?php unset($_SESSION['success']); ?>
	<?php endif; ?>

	<p><a href="choose_category.php"><button type="button">+ Add Complaint</button></a></p>

	<p>
		<?php if ($showAll): ?>
			<a href="index.php">Hide old complaints</a>
		<?php else: ?>
			<a href="index.php?show=all">Show all (<?php echo $total - count($visible); ?> hidden)</a>
		<?php endif; ?>
	</p>

	<table border="1">
		<tr>
			<th>Reference No.</th>
			<th>Department</th>
			<th>Category</th>
			<th>Description</th>
			<th>Address</th>
			<th>Status</th>
			<th>Date</th>
			<th>Photo</th>
			<th colspan="2">Actions</th>
			<th colspan="2">FeedBack</th>
		</tr>

		<?php if (count($visible) == 0) { ?>
			<tr>
				<td colspan="10">No complaints to show.</td>
			</tr>
		<?php } ?>

		<?php foreach ($visible as $row) { ?>
			<tr>
				<td><?php echo htmlspecialchars($row['reference_no']); ?></td>
				<td><?php echo htmlspecialchars($row['department']); ?></td>
				<td><?php echo htmlspecialchars($row['category']); ?></td>
				<td><?php echo htmlspecialchars($row['description']); ?></td>
				<td>
					<?php echo htmlspecialchars($row['street'] . ', ' . $row['barangay']); ?>
					<?php if ($row['landmark'] != ''): ?>
						<br>Near <?php echo htmlspecialchars($row['landmark']); ?>
					<?php endif; ?>
				</td>
				<td><?php echo htmlspecialchars($row['status']); ?></td>
				<td><?php echo date("M d, Y", strtotime($row['date_submitted'])); ?></td>
				<td>
					<?php if ($row['photo_path'] != ''): ?>
						<img src="<?php echo htmlspecialchars($row['photo_path']); ?>" width="100">
					<?php else: ?>
						No photo
					<?php endif; ?>
				</td>
				<td>
					<?php if ($row['status'] == 'Pending'): ?>
						<form method="post" action="edit_complain.php">
							<input type="hidden" name="edit_id" value="<?php echo $row['ID']; ?>">
							<button type="submit">Edit</button>
						</form>
					<?php else: ?>
						<button type="button" disabled>Edit</button>
					<?php endif; ?>
				</td>

				<td>
					<?php if ($row['status'] == 'Pending'): ?>
						<a href="delete_complain.php?id=<?php echo $row['ID']; ?>"
						class="btn btn-danger btn-sm"
						onclick="return confirm('Are you sure you want to delete this complaint? This cannot be undone.');">Delete</a>
					<?php else: ?>
						<button type="button" class="btn btn-danger btn-sm" disabled>Delete</button>
					<?php endif; ?>
				</td>

				<td>
					<?php if ($row['status'] == 'Pending' || $row['status'] == 'Under Investigation' || $row['status'] == 'Action Taken') { ?>
						<span style="color:gray;">Please wait for further updates</span>
					<?php } else if ($row['feedback_id']) { ?>
						Feedback sent
					<?php } else { ?>
						<a href="user_feedback.php?id=<?php echo $row['ID']; ?>">Give Feedback</a>
					<?php } ?>
					<?php ?>
				</td>
			</tr>
		<?php } ?>
	</table>
=======
		document.querySelectorAll('.updates-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var panel = document.getElementById(btn.dataset.target);
				var opening = panel.hidden;
				panel.hidden = !opening;
				btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
			});
		});
	</script>
	<?php include "side_end.php"; ?>
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
</body>

</html>