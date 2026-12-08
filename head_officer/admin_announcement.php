<?php
session_start();
require_once "../dbconn.php";
require_once __DIR__ . "/../notifications_lib.php"; // [NOTIFICATIONS] added: loads the bell notification functions (notifications_lib.php)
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

if (!$account || $account['status'] != 'barangay_captain') {
    session_destroy();
    header("location:../index.php");
    exit();
}

require_once "../check_password.php";

$error = "";

$types = ['Service Advisory', 'Public Announcement', 'Community Update'];
$badgeColors = [
    'Service Advisory' => 'bg-danger',
    'Public Announcement' => 'bg-primary',
    'Community Update' => 'bg-success'
];


if (isset($_POST['post'])) {
    csrf_check();
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $type = $_POST['type'] ?? '';

    if ($title == "" || $message == "") {
        $error = "Please fill in both the title and the message.";
    } elseif (strlen($title) > 150) {
        $error = "Title is too long (150 characters max).";
    } elseif (!in_array($type, $types, true)) {
        $error = "Please choose a valid announcement type.";
    } else {
        $insert = $pdo->prepare("INSERT INTO announcements (title, message, type, acc_id) VALUES (:title, :message, :type, :acc_id)");
        $insert->execute([
            ':title' => $title,
            ':message' => $message,
            ':type' => $type,
            ':acc_id' => $_SESSION['ID']
        ]);
        // [NOTIFICATIONS] added: tell every resident (email too only for a Service Advisory)
        notify_role($pdo, 'user', 'announcement', $type . ': ' . $title, mb_substr($message, 0, 300), 'user/announcements.php#a' . (int) $pdo->lastInsertId(), $type === 'Service Advisory');

        header("location:admin_announcement.php");
        exit();
    }
}

if (isset($_POST['delete'])) {
    csrf_check();
    $delete = $pdo->prepare("DELETE FROM announcements WHERE ID = ?");
    $delete->execute([$_POST['announcement_id']]);

    header("location:admin_announcement.php");
    exit();
}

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
    <link rel="stylesheet" href="../assets/css/officer.css">
    <link rel="stylesheet" href="../assets/css/user.css">
</head>


<body>
    <?php
    $pageWidth = 'wide';
    require_once "sidebar.php";
    ?>

    <div class="container-fluid p-4 announcements-page">

        <div>
            <h1  class="announcements-header">Announcements</h1>
        </div>

        <!-- WRITE ANNOUNCEMENT -->
        <div class="card shadow-sm p-4 mb-4 announcement-form-card">
            <h5>Write an Announcement</h5>

            <?php if ($error != ''): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <?php echo csrf_field(); ?>

                <div class="mb-3">
                    <label for="type" class="form-label">Type</label>
                    <select class="form-select" id="type" name="type" required>
                        <?php foreach ($types as $t): ?>
                            <option value="<?php echo htmlspecialchars($t); ?>"
                                <?php if (($_POST['type'] ?? 'Public Announcement') === $t) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($t); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" class="form-control" id="title"
                        name="title" maxlength="150" required
                        value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="message" class="form-label">Message</label>
                    <textarea class="form-control" id="message"
                        name="message" rows="4" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>

                <button type="submit" name="post" class="btn btn-primary">
                    Post Announcement
                </button>
            </form>
        </div>

        <!-- POSTED ANNOUNCEMENTS -->
        <div class="posted-announcements">
            <div class="posted-header">
                <h5>Posted Announcements</h5>
            </div>

            <?php if (count($announcements) == 0): ?>
                <div class="card p-4 text-center">
                    <p class="text-muted mb-0">No announcements yet.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($announcements as $a): ?>
                <div class="card shadow-sm p-4 mb-3 announcement-card">

                    <div class="announcement-card-head">
                        <div>
                            <h5 class="mb-2">
                                <span class="badge <?php echo $badgeColors[$a['type']] ?? 'bg-secondary'; ?>">
                                    <?php echo htmlspecialchars($a['type']); ?>
                                </span>
                            </h5>

                            <h4><?php echo htmlspecialchars($a['title']); ?></h4>

                            <small class="text-muted">
                                <?php echo date("M d, Y h:i A", strtotime($a['date_posted'])); ?>
                            </small>
                        </div>

                        <form method="post"
                            onsubmit="return confirm('Delete this announcement?');">
                            <?php echo csrf_field(); ?>

                            <input type="hidden" name="announcement_id"
                                value="<?php echo $a['ID']; ?>">

                            <button type="submit" name="delete"
                                class="btn btn-sm btn-danger">
                                Delete
                            </button>
                        </form>
                    </div>

                    <div class="announcement-message">
                        <?php echo nl2br(htmlspecialchars($a['message'])); ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <?php require_once "sidebar_end.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>
</body>

</html>