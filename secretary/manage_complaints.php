<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'secretary') {
	session_destroy();
	header("location:../index.php");
	exit();
}

require_once "../check_password.php";

$badge = [
	'Pending' => 'bg-warning text-white',
	'Under Investigation' => 'bg-info text-white',
	'Action Taken' => 'bg-primary text-white',
	'Resolved' => 'bg-success text-white',
	'Rejected' => 'bg-danger text-white'
];


// which department did the admin pick? (empty = none yet)
$department = "";
if (isset($_GET['department'])) {
	$department = $_GET['department'];
}

if ($department == "") {
	// step 1: list of departments + all complaints (for the counts)
	$prep = $pdo->prepare("SELECT DISTINCT department FROM categories");
	$prep->execute();
	$departments = $prep->fetchAll();

	$prep = $pdo->prepare("SELECT department, status FROM complaints");
	$prep->execute();
	$all = $prep->fetchAll();
} else {
	// step 2: complaints of the picked department, Pending first, oldest first
	$prep = $pdo->prepare("SELECT complaints.*, accounts.username, a.firstname AS assigned_name
		FROM complaints
		JOIN accounts ON complaints.acc_id = accounts.ID
		LEFT JOIN accounts a ON complaints.assigned_to = a.ID
		WHERE complaints.department = :department
		ORDER BY FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
	$prep->execute([":department" => $department]);
	$complaints = $prep->fetchAll();
}
?>

<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Manage Complaints</title>
	<link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/flatly/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/officer.css">
	<link rel="stylesheet" href="../assets/css/user.css">
	<link rel="stylesheet" href="../assets/css/photo-viewer.css">
</head>

<body>
	<?php $pageWidth = 'wide';
	require_once "sidebar.php"; ?>
	<div class="container-fluid p-4">
		<h1>Manage Complaints</h1>

		<?php if ($department == ""): ?>

			<p class="fs-5">Pick a department:</p>
			<?php foreach ($departments as $d): ?>
				<?php
				$total = 0;
				$pending = 0;
				foreach ($all as $a) {
					if ($a['department'] == $d['department']) {
						$total++;
						if ($a['status'] == "Pending") {
							$pending++;
						}
					}
				}
				?>
				<a class="dept-link" href="manage_complaints.php?department=<?php echo urlencode($d['department']); ?>">
					<span><?php echo htmlspecialchars($d['department']); ?></span>
					<small>Total: <?php echo $total; ?> &nbsp;|&nbsp; Pending: <?php echo $pending; ?></small>
				</a>
			<?php endforeach; ?>

		<?php else: ?>

			<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
				<h2 class="mb-0"><?php echo htmlspecialchars($department); ?></h2>
				<a href="manage_complaints.php" class="btn btn-warning btn-lg m-0 back-dept">Back to departments</a>
			</div>

			<?php if (count($complaints) == 0): ?>
				<p>No complaints for this department.</p>
			<?php endif; ?>

			<?php foreach ($complaints as $c): ?>
				<div class="c-card">

					<!-- CATEGORY AND STATUS -->
					<div class="c-card-head">
						<h3><?php echo htmlspecialchars($c['category']); ?></h3>

						<span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>">
							<?php echo htmlspecialchars($c['status']); ?>
						</span>
					</div>

					<!-- COMPLAINT CONTENT -->
					<div class="c-split">

						<!-- PHOTO / VIDEO -->
						<?php if ($c['photo_path'] != ''): ?>
							<?php
							$mediaIsVideo = in_array(
								strtolower(pathinfo($c['photo_path'], PATHINFO_EXTENSION)),
								['mp4', 'mov', 'webm']
							);
							?>

							<div class="c-photo">
								<?php if ($c['photo_path'] != ''): ?>
									<?php $isVideo = in_array(strtolower(pathinfo($c['photo_path'], PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']); ?>
									<div class="cc-side">
										<?php if ($isVideo): ?>
											<video src="../photo.php?id=<?php echo (int) $c['ID']; ?>" class="cc-photo" controls preload="metadata" playsinline></video>
											<p class="cc-photo-note">Tap play to watch the video.</p>
										<?php else: ?>
											<img src="../photo.php?id=<?php echo (int) $c['ID']; ?>" alt="Photo of the complaint" class="cc-photo zoomable">
											<p class="cc-photo-note">Tap the photo to see it bigger.</p>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<!-- COMPLAINT INFORMATION -->
						<div class="c-info">
							<p class="meta">
								<strong>Place:</strong>
								<?php echo htmlspecialchars($c['street'] . ', ' . $c['barangay']); ?>
								<?php if ($c['landmark'] != ''): ?>
									(<?php echo htmlspecialchars((stripos(ltrim($c['landmark']), 'near ') === 0 ? '' : 'near ') . ltrim($c['landmark'])); /* [CHANGED] no "near near" when the resident already typed "near" */ ?>)
								<?php endif; ?>
							</p>
							<p class="meta">
								<strong>Sent by:</strong>
								<?php echo htmlspecialchars($c['username']); ?>
							</p>
							<p class="meta">
								<strong>Date:</strong>
								<?php echo date("M d, Y", strtotime($c['date_submitted'])); ?>
							</p>
							<p class="fs-5 mt-3 mb-3">
								<?php echo nl2br(htmlspecialchars($c['description'])); ?>
							</p>
							<p class="meta">
								<strong>Assigned to:</strong>

								<?php if ($c['assigned_to'] == $_SESSION['ID']): ?>
									<span class="badge bg-success">Me</span>

								<?php elseif ($c['assigned_to'] == '' && $c['department'] == 'Katarungang Pambarangay'): ?>
									<?php echo htmlspecialchars($c['secretary_name'] ?? 'Secretary'); ?>

								<?php elseif ($c['assigned_to'] == ''): ?>
									<span class="badge bg-secondary">Not assigned yet</span>

								<?php else: ?>
									<?php echo htmlspecialchars($c['assigned_name']); ?>
								<?php endif; ?>
							</p>
							<p class="meta">
								<strong>Priority:</strong>
								<?php echo $c['priority'] == '' ? 'Not set' : htmlspecialchars($c['priority']); ?>

								&nbsp;&nbsp;

								<strong>Deadline:</strong>

								<?php if ($c['deadline'] == ''): ?>
									Not set
								<?php else: ?>
									<?php echo date("M d, Y", strtotime($c['deadline'])); ?>

									<?php if ($c['deadline'] < date("Y-m-d") && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
										<span class="badge bg-danger fs-6">Overdue</span>
									<?php endif; ?>
								<?php endif; ?>
							</p>

							<p class="meta small">
								Reference No.: <?php echo htmlspecialchars($c['reference_no']); ?>
							</p>

						</div>
					</div>
					<!-- ACTIONS -->
					<div class="c-actions">
						<form method="post" action="manage_edit_complaints.php">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="manage_id" value="<?php echo (int) $c['ID']; ?>">
							<button type="submit" class="btn btn-primary">Manage</button>
						</form>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>
	</div>
	<div id="lightbox">
		<button type="button" class="lb-close">Close</button>
		<img alt="Enlarged photo">
	</div>
	<script>
		// click a photo to see it big; click anywhere, press Close or Esc to go back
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
	</script>
	<?php require_once "sidebar_end.php"; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>