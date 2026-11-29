<?php
$prep = $pdo->prepare("SELECT must_change_password FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);

if ($prep->fetchColumn()) {
    header("location:../change_password.php");
    exit();
}
?>