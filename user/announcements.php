<?php
session_start();
require_once "../dbconn.php";

if (!isset($_SESSION['ID'])) {
	header("location:../index.php");
	exit();
}

$badgeColors = [
	'Service Advisory' => 'bg-danger',
	'Public Announcement' => 'bg-primary',
	'Community Update' => 'bg-success'
];

$prep = $pdo->prepare("SELECT * FROM announcements ORDER BY ID DESC");
$prep->execute();
$announcements = $prep->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Announcements</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<style>
		.ann-full h3 { font-size: 1.4rem; }
		.ann-full p { font-size: 1.15rem; }
		/* the announcement the resident clicked on the dashboard */
		.ann-full:target { background: #fff8d6 !important; border: 2px solid #f1b600 !important; }

		/* big Back button for seniors: natural width, same look as the Cancel buttons elsewhere */
		.back-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			box-sizing: border-box;
			min-height: 3.4rem;
			padding: .8rem 2.25rem;
			margin-bottom: 1rem;
			font-size: 1.35rem;
			font-weight: 700;
			line-height: 1.2;
			border: 2px solid #0b2a5b;
			border-radius: .6rem;
			background: #fff;
			color: #0b2a5b;
			text-decoration: none;
		}
		.back-btn:hover { background: #0b2a5b; color: #fff; }
		.back-btn:focus-visible { outline: 3px solid #f1b600; outline-offset: 2px; }
	</style>
</head>
<body>
	<?php $active = 'announcements'; include "side_start.php"; ?>
	<div class="page-wrap">
		<h1>Announcements</h1>

		<a href="index.php" class="back-btn">Back</a>

		<?php if (count($announcements) == 0): ?>
			<p>No announcements yet.</p>
		<?php endif; ?>

		<?php foreach ($announcements as $a): ?>
			<div id="a<?php echo $a['ID']; ?>" class="ann-full" style="border:1px solid #999; padding:10px; margin-bottom:10px;">
				<span class="badge <?php echo $badgeColors[$a['type']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($a['type']); ?></span>
				<h3 style="margin:0;"><?php echo htmlspecialchars($a['title']); ?></h3>
				<small><?php echo date("M d, Y h:i A", strtotime($a['date_posted'])); ?></small>
				<p><?php echo nl2br(htmlspecialchars($a['message'])); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
	<?php include "side_end.php"; ?>
</body>
</html>