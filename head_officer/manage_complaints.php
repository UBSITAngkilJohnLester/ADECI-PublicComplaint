<?php
session_start();
require_once "../dbconn.php";
require_once "../cleanup.php";

if (!isset($_SESSION['ID'])) {
	session_destroy();
	header("location:../index.php");
	exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'barangay_captain') {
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

deleteOldComplaints($pdo);

$department = "";
if (isset($_GET['department'])) {
	$department = $_GET['department'];
}

if ($department == "") {
	$prep = $pdo->prepare("SELECT DISTINCT department FROM categories");
	$prep->execute();
	$departments = $prep->fetchAll();

	$prep = $pdo->prepare("SELECT department, status FROM complaints");
	$prep->execute();
	$all = $prep->fetchAll();
} else {
	$prep = $pdo->prepare("SELECT complaints.*, accounts.username,
			((complaints.status = 'Rejected' AND complaints.closed_at < NOW() - INTERVAL 7 DAY)
			OR (complaints.status = 'Resolved' AND complaints.closed_at < NOW() - INTERVAL 30 DAY)) AS is_old
		FROM complaints
		JOIN accounts ON complaints.acc_id = accounts.ID
		WHERE complaints.department = :department
		ORDER BY FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
	$prep->execute([":department" => $department]);
	$complaints = $prep->fetchAll();

	$showAll = isset($_GET['show']) && $_GET['show'] == 'all';
	$hidden = 0;
	if (!$showAll) {
		$visible = [];
		foreach ($complaints as $c) {
			if ($c['is_old']) {
				$hidden++;
			} else {
				$visible[] = $c;
			}
		}
		$complaints = $visible;
	}
}
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Manage Complaints</title>
	<link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/flatly/bootstrap.min.css" rel="stylesheet">

	<style>
		html {
			font-size: 112.5%;
		}

		/* "Back to departments": a tiny bit smaller than the other big buttons */
		.main a.btn.back-dept {
			min-height: 3.1rem;
			padding: .65rem 1.65rem;
			font-size: 1.25rem;
		}

		.c-split {
			display: flex;
			flex-wrap: wrap;
			gap: 1.25rem;
			align-items: flex-start;
		}

		.c-info {
			flex: 1 1 320px;
			min-width: 0;
		}

		.c-photo {
			flex: 0 0 240px;
			max-width: 100%;
			text-align: center;
		}

		.c-photo img {
			width: 100%;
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
			border: 2px solid #f1b600 !important;
			font-size: 1.3rem;
			padding: .6rem 1.6rem;
			cursor: pointer;
		}

		.lightbox button.lightbox-close:hover {
			background: #0b2a5b !important;
			border-color: #0b2a5b !important;
			color: #fff !important;
		}
	</style>
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
</head>

<body>
	<?php require_once "sidebar.php"; ?>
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

<<<<<<< HEAD
		<h3><?php echo htmlspecialchars($department); ?></h3>
		<p><a href="manage_complaints.php" class="btn btn-warning btn-lg mb-3">Back to departments</a></p>
		<p>
			<?php if ($showAll): ?>
				<a href="manage_complaints.php?department=<?php echo urlencode($department); ?>" class="btn btn-secondary">Hide old complaints</a>
			<?php else: ?>
				<a href="manage_complaints.php?department=<?php echo urlencode($department); ?>&show=all" class="btn btn-secondary">Show all (<?php echo $hidden; ?> hidden)</a>
			<?php endif; ?>
		</p>
=======
			<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
				<h2 class="mb-0"><?php echo htmlspecialchars($department); ?></h2>
				<a href="manage_complaints.php" class="btn btn-warning btn-lg m-0 back-dept">Back to departments</a>
			</div>
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea

			<?php if (count($complaints) == 0): ?>
<<<<<<< HEAD
				<tr>
					<td colspan="11">No complaints to show.</td>
				</tr>
=======
				<p>No complaints for this department.</p>
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
			<?php endif; ?>

			<?php foreach ($complaints as $c): ?>
				<div class="c-card">
					<div class="c-card-head">
						<h3><?php echo htmlspecialchars($c['category']); ?></h3>
						<span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
					</div>

					<div class="c-split">
						<div class="c-info">
							<p class="fs-5 mt-2 mb-2"><?php echo htmlspecialchars($c['description']); ?></p>

							<p class="meta"><strong>Place:</strong> <?php echo htmlspecialchars($c['street'] . ', ' . $c['barangay']); ?><?php if ($c['landmark'] != ''): ?> (near <?php echo htmlspecialchars($c['landmark']); ?>)<?php endif; ?></p>
							<p class="meta"><strong>Sent by:</strong> <?php echo htmlspecialchars($c['username']); ?></p>
							<p class="meta"><strong>Date:</strong> <?php echo date("M d, Y", strtotime($c['date_submitted'])); ?></p>
							<p class="meta">
								<strong>Priority:</strong> <?php echo $c['priority'] == '' ? 'Not set' : htmlspecialchars($c['priority']); ?>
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
							<p class="meta small">Reference No.: <?php echo htmlspecialchars($c['reference_no']); ?></p>

							<div class="c-actions">
								<form method="post" action="manage_edit_complaints.php">
									<input type="hidden" name="manage_id" value="<?php echo $c['ID']; ?>">
									<button type="submit" class="btn btn-primary btn-lg">Manage</button>
								</form>
							</div>
						</div>

						<?php if ($c['photo_path'] != ''): ?>
							<div class="c-photo">
								<a href="../photo.php?id=<?php echo (int) $c['ID']; ?>" class="photo-link" title="Click to see it bigger">
									<img src="../photo.php?id=<?php echo (int) $c['ID']; ?>" class="img-thumbnail" alt="Photo of the problem" loading="lazy">
								</a>
								<p class="meta small mb-0">Click the photo to see it bigger.</p>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>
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
				if (e.key === 'Escape') {
					box.hidden = true;
				}
			});
		})();
	</script>
	<?php require_once "sidebar_end.php"; ?>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>