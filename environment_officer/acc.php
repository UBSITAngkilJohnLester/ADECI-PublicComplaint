<?php
session_start();
require_once "../dbconn.php";

if (!isset($_SESSION['ID'])) {
    session_destroy();
    header("location:../index.php");
    exit();
}

//check account status
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'environment_officer') {
    session_destroy();
    header("location:../index.php");
    exit();
}

require_once "../check_password.php";

$sql = "SELECT * FROM accounts WHERE ID = ?";
$prep = $pdo->prepare($sql);
$prep->execute([$_SESSION['ID']]);
$row = $prep->fetch();

?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css">
	<link rel="stylesheet" href="../assets/css/officer.css">
	<link rel="stylesheet" href="../assets/css/user.css">
</head>


<body class="page-account">
    <?php
    $pageWidth = 'wide';
    $active = 'account';
    include "sidebar.php";
    ?>

    <div class="account-wrap">

        <div class="account-header">
            <h1>Account Details</h1>
        </div>

        <div class="account-card">

            <table class="account-table">
                <tr>
                    <th>First Name:</th>
                    <td><?php echo htmlspecialchars($row['firstname']); ?></td>
                </tr>
                <tr>
                    <th>Last Name:</th>
                    <td><?php echo htmlspecialchars($row['lastname']); ?></td>
                </tr>
                <tr>
                    <th>Address:</th>
                    <td><?php echo htmlspecialchars($row['address']); ?></td>
                </tr>
                <tr>
                    <th>Contact Number:</th>
                    <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                </tr>
                <tr>
                    <th>Username:</th>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                </tr>
            </table>

            <div class="account-actions">
                <div class="left-actions">
                    <form action="edit_acc.php" method="post">
                        <button name="edit_acc" class="edit-btn">Edit</button>
                    </form>

                    <a href="index.php" class="back-btn">Back</a>
                </div>

                <a href="logout.php" class="logout-icon"
                    title="Logout" aria-label="Logout">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        width="22" height="22" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>

        </div>
    </div>

    <?php include "sidebar_end.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>
</body>


</html>