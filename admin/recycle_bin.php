
<?php
session_start();
require_once "../dbconn.php";
require_once "../csrf.php";

if (!isset($_SESSION['ID'])) {
    session_destroy();
    header("location:../index.php");
    exit();
}

// Check account status and get the admin's information for activity logs.
$prep = $pdo->prepare("
    SELECT status, firstname, lastname
    FROM accounts
    WHERE ID = ?
");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!$account || $account['status'] != 'admin') {
    session_destroy();
    header("location:../index.php");
    exit();
}

// Get the real column names of a table
function table_columns(PDO $pdo, string $table): array
{
    $cols = [];

    foreach ($pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll() as $c) {
        $cols[] = $c['Field'];
    }

    return $cols;
}

// Put one saved row back into a table
function put_back_row(PDO $pdo, string $table, array $row, array $columns): void
{
    $data = array_intersect_key($row, array_flip($columns));
    $names = array_keys($data);

    if (empty($names)) {
        throw new Exception("No valid columns to restore.");
    }

    $sql = "INSERT INTO `$table` (`" . implode('`, `', $names) . "`) VALUES (" .
        implode(', ', array_fill(0, count($names), '?')) . ")";

    $pdo->prepare($sql)->execute(array_values($data));
}

// Delete photo and video files belonging to one bin item
function remove_bin_files(array $item): void
{
    $paths = [];

    $complaint = json_decode((string) $item['complaint_data'], true);

    if (is_array($complaint) && !empty($complaint['photo_path'])) {
        $paths[] = $complaint['photo_path'];
    }

    $photos = json_decode((string) $item['photos_data'], true);

    if (is_array($photos)) {
        foreach ($photos as $p) {
            if (!empty($p['photo_path'])) {
                $paths[] = $p['photo_path'];
            }
        }
    }

    foreach ($paths as $path) {
        // basename() keeps the file inside the uploads folder
        $file = __DIR__ . '/../user/uploads/' . basename($path);

        if (is_file($file)) {
            unlink($file);
        }
    }
}

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // ---------- Restore one complaint ----------
    if (isset($_POST['restore_id'])) {
        $prep = $pdo->prepare("SELECT * FROM recycle_bin WHERE ID = ?");
        $prep->execute([(int) $_POST['restore_id']]);
        $item = $prep->fetch();

        if ($item) {
            $pdo->beginTransaction();

            try {
                $complaint = json_decode(
                    $item['complaint_data'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                $feedback = json_decode((string) $item['feedback_data'], true) ?: [];
                $photos = json_decode((string) $item['photos_data'], true) ?: [];

                // Keep the old ID if it is free
                $check = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE ID = ?");
                $check->execute([$complaint['ID'] ?? 0]);

                if ($check->fetchColumn() > 0) {
                    unset($complaint['ID']);
                }

                // Restore complaint
                put_back_row(
                    $pdo,
                    'complaints',
                    $complaint,
                    table_columns($pdo, 'complaints')
                );

                $newId = isset($complaint['ID'])
                    ? (int) $complaint['ID']
                    : (int) $pdo->lastInsertId();

                // Restore feedback
                $feedbackCols = table_columns($pdo, 'feedback');

                foreach ($feedback as $f) {
                    unset($f['ID']);
                    $f['complaint_id'] = $newId;

                    put_back_row($pdo, 'feedback', $f, $feedbackCols);
                }

                // Restore complaint update photos
                $photoCols = table_columns($pdo, 'complaint_update_photos');

                foreach ($photos as $p) {
                    unset($p['ID']);
                    $p['complaint_id'] = $newId;

                    put_back_row($pdo, 'complaint_update_photos', $p, $photoCols);
                }

                // Remove from recycle bin
                $pdo->prepare("DELETE FROM recycle_bin WHERE ID = ?")
                    ->execute([$item['ID']]);

                // [ACTIVITY LOG] Record successful complaint restoration.
                $actorName = trim(
                    $account['firstname'] . ' ' . $account['lastname']
                );

                $log = $pdo->prepare("
                    INSERT INTO complaint_activity_log (
                        complaint_id,
                        reference_no,
                        category,
                        activity_type,
                        action,
                        old_value,
                        new_value,
                        actor_name,
                        actor_role,
                        happened_at
                    ) VALUES (
                        ?, ?, ?, 'restoration',
                        'Complaint Restored',
                        'Deleted',
                        'Restored',
                        ?, ?, NOW()
                    )
                ");

                $log->execute([
                    $newId,
                    $item['reference_no'],
                    $item['category'],
                    $actorName,
                    $account['status']
                ]);

                // Commit restoration and activity log together.
                $pdo->commit();

                $message = "Complaint " . $item['reference_no'] . " was restored.";

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "That complaint could not be restored. Nothing was changed.";
                $messageType = 'danger';
            }
        }
    }

    // ---------- Permanently delete one complaint ----------
    if (isset($_POST['forever_id'])) {
        $prep = $pdo->prepare("SELECT * FROM recycle_bin WHERE ID = ?");
        $prep->execute([(int) $_POST['forever_id']]);
        $item = $prep->fetch();

        if ($item) {
            try {
                $pdo->beginTransaction();

                // Record permanent deletion
                $log = $pdo->prepare("
                    INSERT INTO permanent_deletion_log
                        (deleted_at, reference_no, category, deleted_by, reason)
                    VALUES
                        (NOW(), ?, ?, ?, 'permanent')
                ");

                $log->execute([
                    $item['reference_no'],
                    $item['category'],
                    $_SESSION['ID']
                ]);

                // Remove complaint from recycle bin
                $delete = $pdo->prepare("DELETE FROM recycle_bin WHERE ID = ?");
                $delete->execute([$item['ID']]);

                $pdo->commit();

                // Delete its photos and videos
                remove_bin_files($item);

                $message = "Complaint " . $item['reference_no'] . " was deleted for good.";

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "The complaint could not be permanently deleted.";
                $messageType = 'danger';
            }
        }
    }

    // ---------- Empty the whole bin ----------
    if (isset($_POST['empty_bin'])) {
        try {
            $pdo->beginTransaction();

            $items = $pdo->query("SELECT * FROM recycle_bin")->fetchAll();

            // Prepare log and delete statements
            $log = $pdo->prepare("
                INSERT INTO permanent_deletion_log
                    (deleted_at, reference_no, category, deleted_by, reason)
                VALUES
                    (NOW(), ?, ?, ?, 'permanent')
            ");

            $delete = $pdo->prepare("DELETE FROM recycle_bin WHERE ID = ?");

            foreach ($items as $item) {
                // Log each complaint separately
                $log->execute([
                    $item['reference_no'],
                    $item['category'],
                    $_SESSION['ID']
                ]);

                $delete->execute([$item['ID']]);
            }

            $pdo->commit();

            // Delete photos and videos after database changes succeed
            foreach ($items as $item) {
                remove_bin_files($item);
            }

            $message = count($items) . " complaint" .
                (count($items) == 1 ? " was" : "s were") .
                " deleted for good.";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "The Recycle Bin could not be emptied.";
            $messageType = 'danger';
        }
    }
}

// ---------- Get recycle bin items ----------
$prep = $pdo->prepare("
    SELECT
        b.ID,
        b.reference_no,
        b.category,
        b.department,
        b.status,
        b.reason,
        b.deleted_at,
        a.firstname,
        a.lastname
    FROM recycle_bin b
    LEFT JOIN accounts a ON b.deleted_by = a.ID
    ORDER BY b.deleted_at DESC, b.ID DESC
    LIMIT 100
");

$prep->execute();
$items = $prep->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recycle Bin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
        crossorigin="anonymous">

    <link rel="stylesheet" href="../assets/css/barangay.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <nav class="navbar navbar-expand-md">
        <div class="container-fluid">

            <span class="navbar-brand">Barangay Camp 7</span>

            <button class="navbar-toggler" type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#sideMenu"
                aria-controls="sideMenu"
                aria-label="Open menu">

                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="offcanvas offcanvas-start" tabindex="-1"
                id="sideMenu"
                aria-labelledby="sideMenuLabel">

                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="sideMenuLabel">Menu</h5>

                    <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="offcanvas"
                        aria-label="Close"></button>
                </div>

                <div class="offcanvas-body">
                    <ul class="navbar-nav flex-grow-1 align-items-md-center gap-md-3">

                        <li class="nav-item">
                            <a class="nav-link" href="index.php">Dashboard</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="activity_logs.php">Activity Logs</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="manage_accounts.php">Manage Accounts</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="pending_accounts.php">Approvals</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="retention.php">Complaint Deletion</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link active" href="recycle_bin.php">Recycle Bin</a>
                        </li>

                        <li class="nav-item ms-md-auto">
                            <a class="nav-link ms-auto" href="logout.php">Logout</a>
                        </li>

                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid p-4">

        <h1>Recycle Bin</h1>

        <p class="mb-3">
            Deleted complaints stay here until you delete them for good.
            Their photos and videos are kept until then.
        </p>

        <?php if ($message != '') { ?>
            <div class="alert alert-<?php echo $messageType ?>">
                <?php echo htmlspecialchars($message) ?>
            </div>
        <?php } ?>

        <?php if (!$items) { ?>

            <div class="alert alert-success">
                The Recycle Bin is empty.
            </div>

        <?php } else { ?>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                <span>
                    <strong><?php echo count($items) ?></strong>
                    complaint<?php echo count($items) > 1 ? 's' : '' ?> in the bin.
                </span>

                <form method="post" class="m-0"
                    onsubmit="return confirm('Delete everything in the bin for good, with all photos and videos? This cannot be undone.');">

                    <?php echo csrf_field(); ?>

                    <button type="submit" name="empty_bin" class="btn btn-danger">
                        Empty Bin
                    </button>

                </form>
            </div>

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Reference No.</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Deleted</th>
                            <th>By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($items as $i) { ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($i['reference_no']) ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($i['category']) ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($i['status']) ?>
                                </td>

                                <td>
                                    <?php echo date("M d, Y h:i A", strtotime($i['deleted_at'])) ?>
                                </td>

                                <td>

                                    <?php
                                    echo $i['firstname'] === null
                                        ? '<span class="text-muted">Unknown</span>'
                                        : htmlspecialchars($i['firstname'] . ' ' . $i['lastname']);
                                    ?>

                                    <small class="text-muted">
                                        (<?php echo $i['reason'] == 'retention' ? '3-month cleanup' : 'admin' ?>)
                                    </small>

                                </td>

                                <td>

                                    <div class="d-flex flex-wrap gap-2">

                                        <form method="post" class="m-0">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="restore_id"
                                                value="<?php echo (int) $i['ID'] ?>">

                                            <button type="submit" class="btn btn-success btn-sm">
                                                Restore
                                            </button>

                                        </form>

                                        <form method="post" class="m-0"
                                            onsubmit="return confirm('Delete this complaint for good, with its photos and videos? This cannot be undone.');">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="forever_id"
                                                value="<?php echo (int) $i['ID'] ?>">

                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                Delete Forever
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        <?php } ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>

</body>
</html>
