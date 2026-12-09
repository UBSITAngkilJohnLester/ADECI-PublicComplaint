<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

$message = "";
$wrongcontact = "";

$usernameexist = false;
$invalidcontact = false;

$firstname = "";
$lastname = "";
$username = "";
$address = "";
$contact = "";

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

if (isset($_POST['edit'])) {
    csrf_check();
    $firstname = trim($_POST['firstname']);   // [CHANGED] saved as plain text; it is escaped when shown (htmlspecialchars here made O'Brien show as O&#039;Brien)
    $lastname = trim($_POST['lastname']);   // [CHANGED] saved as plain text; it is escaped when shown (htmlspecialchars here made O'Brien show as O&#039;Brien)
    $username = trim($_POST['username']);   // [CHANGED] saved as plain text; it is escaped when shown (htmlspecialchars here made O'Brien show as O&#039;Brien)
    $address = trim($_POST['address']);   // [CHANGED] saved as plain text; it is escaped when shown (htmlspecialchars here made O'Brien show as O&#039;Brien)
    $contact = trim($_POST['contact']);   // [CHANGED] saved as plain text; it is escaped when shown (htmlspecialchars here made O'Brien show as O&#039;Brien)
    $id = $_SESSION['ID'];

    $sql = "SELECT username FROM accounts WHERE id != ? AND username = ?";
    $prep = $pdo->prepare($sql);
    $prep->execute([$id, $username]);
    $rows = $prep->fetch();

    if ($rows) {
        $usernameexist = true;
        $message = "Username already exists. Try a different one.";
        $username = "";
    }

    if (!preg_match('/^[0-9]{11}$/', $contact)) {
        $invalidcontact = true;
        $wrongcontact = "Invalid contact number.";
        $contact = "";
    }

    if (!$usernameexist && !$invalidcontact) {
        $sql2 = "UPDATE accounts SET firstname = ?, lastname = ?, username = ?, contact_number = ?, address = ? WHERE id = ?";
        $prep2 = $pdo->prepare($sql2);
        $prep2->execute([
            $firstname,
            $lastname,
            $username,
            $contact,
            $address,
            $id
        ]);

        header("location:index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Account</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/barangay.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/officer.css">
    <link rel="stylesheet" href="../assets/css/user.css">
</head>

<body class="page-edit-account">
    <?php
    $pageWidth = 'wide';
    $active = 'account';
    include "sidebar.php"; ?>
    <h1>Edit Details</h1>
    <div class="edit-account-wrap">
        <div class="card edit-account-card p-4">

            <?php if (!empty($message)) { ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php } ?>

            <?php if (!empty($wrongcontact)) { ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($wrongcontact, ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php } ?>



            <form method="post">
                <?php echo csrf_field(); ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="firstname" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstname"
                                name="firstname"
                                value="<?php echo htmlspecialchars($row['firstname']); ?>"
                                placeholder="e.g. Marie" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="lastname" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastname"
                                name="lastname"
                                value="<?php echo htmlspecialchars($row['lastname']); ?>"
                                placeholder="e.g. Santos" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <input type="text" class="form-control" id="address"
                        name="address"
                        value="<?php echo htmlspecialchars($row['address']); ?>"
                        placeholder="e.g. Camp 7 Washingan" required>
                </div>

                <div class="mb-3">
                    <label for="contact" class="form-label">Contact No.</label>
                    <input type="text" class="form-control" id="contact"
                        name="contact"
                        value="<?php echo htmlspecialchars($row['contact_number']); ?>"
                        placeholder="e.g. 09776655520" required>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username"
                        name="username"
                        value="<?php echo htmlspecialchars($row['username']); ?>"
                        placeholder="e.g. marieS" required>
                </div>

                <div class="edit-account-actions">
                    <button type="submit" name="edit" class="btn btn-primary">
                        Save Changes
                    </button>

                    <a href="acc.php" class="btn btn-warning">
                        Cancel
                    </a>
                </div>
            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>

    <?php include "sidebar_end.php"; ?>
</body>

</html>