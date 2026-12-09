<?php
session_start();
require_once "../dbconn.php";

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID'] ?? 0]);   // [CHANGED] ?? 0: no "Undefined array key" warning when logged out
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || !$account || $account['status'] != 'user') {   // [CHANGED] added !$account (deleted account)
	session_destroy();
	header("location:../index.php");
	exit();
}

$search = "";
if (isset($_GET['search'])) {
	$search = trim($_GET['search']);
}

// "Other Concern" is left out of the list, it has its own link at the bottom
$sql = "SELECT * FROM categories WHERE category LIKE ? AND category != 'Other Concern'";
$prep = $pdo->prepare($sql);
$prep->execute(["%" . $search . "%"]);
$rows = $prep->fetchAll();
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<title>Choose Category</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>

<body class="page-category">
	<?php 
	$active = 'complaints';
	include "side_start.php"; ?>
	<div class="page-wrap">
		<h1>What is your complaint about?</h1>
		<form method="GET" action="choose_category.php" class="category-search">
			<input type="text" name="search"
				value="<?php echo htmlspecialchars($search); ?>"
				placeholder="Search (e.g. garbage, water, park)">
			<button type="submit" class="search-btn">Search</button>
			<button type="button" class="search-btn"
				onclick="window.location.href='index.php'">
				Cancel
			</button>
		</form>
		<table class="category-table">
			<tr>
				<th>Category</th>
			</tr>
			<?php if (count($rows) == 0): ?>
				<tr>
					<td>No category found. Try another word, or pick "Other Concern" below.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($rows as $row): ?>
				<tr>
					<td>
						<a href="insert_complain.php?category=<?php echo urlencode($row['category']); ?>"
							class="category-link">
							<?php echo htmlspecialchars($row['category']); ?>
						</a>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php if (count($rows) == 0): ?>
    <p>
        Can't find it?
        <a href="insert_complain.php?category=Other+Concern" class="other-link">
            Other Concern
        </a>
    </p>
<?php endif; ?>
	</div>
	<?php include "side_end.php"; ?>
</body>

</html>