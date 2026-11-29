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

if (!$account || $account['status'] != 'admin') {
    session_destroy();
    header("location:../index.php");
    exit();
}

function generateTempPassword(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($chars) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_id'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $targetId = (int) $_POST['reset_id'];

    $prep = $pdo->prepare("SELECT username, status FROM accounts WHERE ID = ?");
    $prep->execute([$targetId]);
    $target = $prep->fetch();

    if (!$target) {
        $error = "Account not found.";
    } elseif ($target['status'] === 'admin') {
        // enforced server-side, not just by the disabled button
        $error = "Admin passwords cannot be reset here.";
    } else {
        $temp = generateTempPassword();
        $hash = password_hash($temp, PASSWORD_DEFAULT);

        $prep = $pdo->prepare("UPDATE accounts SET password = ?, must_change_password = 1 WHERE ID = ?");
        $prep->execute([$hash, $targetId]);

        $message = "Password for <strong>" . htmlspecialchars($target['username']) .
            "</strong> was reset. Temporary password: <code>" . htmlspecialchars($temp) .
            "</code><br>Copy it now. It won't be shown again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../assets/css/barangay.css">
</head>

<body>
    <h1>Manage Accounts</h1>
    <a href="logout.php">logout</a>
    <a href="index.php">Back</a>
    <hr>
    <a href="add_acc.php">+New Account</a>
    <hr>
    <?php if ($message) echo "<p>$message</p>"; ?>
    <?php if ($error) echo "<p style='color:red'>" . htmlspecialchars($error) . "</p>"; ?>
    <table border="1">
        <tr>
            <th>Username</th>
            <th>Address</th>
            <th>Contact Number</th>
            <th>Status</th>
            <th>Reset Password</th>
        </tr>
        <?php
        $sql = "SELECT * FROM accounts ORDER BY status";
        $prep = $pdo->prepare($sql);
        $prep->execute();
        $rows = $prep->fetchAll();
        foreach ($rows as $row) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']) ?></td>
                <td><?php echo htmlspecialchars($row['address']) ?></td>
                <td><?php echo htmlspecialchars($row['contact_number']) ?></td>
                <td><?php echo htmlspecialchars($row['status']) ?></td>
                <td><?php if ($row['status'] == "admin") { ?>
                        <button disabled>Reset Password</button>
                    <?php } else { ?>
                        <form method="post"
                            onsubmit="return confirm('Reset password for this account?');">
                            <input type="hidden" name="csrf" value="<?php echo $_SESSION['csrf']; ?>">
                            <input type="hidden" name="reset_id" value="<?php echo (int) $row['ID']; ?>">
                            <button type="submit">Reset Password</button>
                        </form> <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</body>

</html>