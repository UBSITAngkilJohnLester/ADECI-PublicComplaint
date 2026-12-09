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

if (!$account || $account['status'] != 'health_officer') {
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

// this officer's department is fixed (must match complaints.department exactly)
$department = "Health and Sanitation";

// complaints of this department, Pending first, oldest first
$prep = $pdo->prepare("SELECT complaints.*, accounts.username, a.firstname AS assigned_name,
        (SELECT COUNT(*) FROM feedback WHERE feedback.complaint_id = complaints.ID AND feedback.resolution_status = 'no') AS not_resolved
    FROM complaints
    JOIN accounts ON complaints.acc_id = accounts.ID
    LEFT JOIN accounts a ON complaints.assigned_to = a.ID
    WHERE complaints.department = :department
    ORDER BY FIELD(complaints.status, 'Pending', 'Under Investigation', 'Action Taken', 'Resolved', 'Rejected'), complaints.ID ASC");
$prep->execute([":department" => $department]);
$complaints = $prep->fetchAll();
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complaints</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/barangay.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/officer.css">
    <link rel="stylesheet" href="../assets/css/user.css">
    <link rel="stylesheet" href="../assets/css/photo-viewer.css">
</head>

<body class="page-dept-complaints">
    <?php
    $pageWidth = 'wide';
    require_once "sidebar.php";
    ?>

    <div class="container-fluid p-4 dept-complaints-page">

        <!-- PAGE HEADER -->
        <div>
            <h1 class="dept-page-header">Complaints</h1>
        </div>

        <?php if (count($complaints) == 0): ?>
            <div class="dept-empty">
                <h4>No Complaints</h4>
                <p>There are currently no complaints for this department.</p>
            </div>
        <?php endif; ?>

        <!-- COMPLAINT CARDS -->
        <?php foreach ($complaints as $c): ?>

            <div class="dept-complaint-card">

                <!-- HEADER -->
                <div class="dept-card-header">
                    <h3><?php echo htmlspecialchars($c['category']); ?></h3>

                    <div class="dept-status">
                        <span class="badge fs-6 <?php echo $badge[$c['status']] ?? 'bg-secondary'; ?>">
                            <?php echo htmlspecialchars($c['status']); ?>
                        </span>

                        <?php if ($c['not_resolved'] > 0 && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                            <span class="badge bg-danger fs-6">
                                Citizen says not resolved
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DETAILS AND MEDIA -->
                <div class="dept-card-body">

                    <!-- MEDIA ON LEFT -->
                    <?php if ($c['photo_path'] != ''): ?>

                        <?php
                        $mediaIsVideo = in_array(
                            strtolower(pathinfo($c['photo_path'], PATHINFO_EXTENSION)),
                            ['mp4', 'mov', 'webm']
                        );
                        ?>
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
                    <?php endif; ?>

                    <!-- INFORMATION ON RIGHT -->
                    <div class="dept-info">

                        <p><strong>Place:</strong>
                            <?php echo htmlspecialchars($c['street'] . ', ' . $c['barangay']); ?>
                            <?php if ($c['landmark'] != ''): ?>
                                (<?php echo htmlspecialchars((stripos(ltrim($c['landmark']), 'near ') === 0 ? '' : 'near ') . ltrim($c['landmark'])); /* [CHANGED] no "near near" when the resident already typed "near" */ ?>)
                            <?php endif; ?>
                        </p>

                        <p><strong>Sent by:</strong>
                            <?php echo htmlspecialchars($c['username']); ?>
                        </p>

                        <p><strong>Date:</strong>
                            <?php echo date("M d, Y", strtotime($c['date_submitted'])); ?>
                        </p>

                        <p class="dept-description">
                            <?php echo htmlspecialchars($c['description']); ?>
                        </p>

                        <p><strong>Assigned to:</strong>
                            <?php if ($c['assigned_to'] == $_SESSION['ID']): ?>
                                <span class="badge bg-success">Me</span>
                            <?php elseif (!empty($c['assigned_name'])): ?>
                                <?php echo htmlspecialchars($c['assigned_name']); ?>
                            <?php else: ?>
                                <span class="badge bg-secondary">Not assigned yet</span>
                            <?php endif; ?>
                        </p>

                        <p>
                            <strong>Priority:</strong>
                            <?php echo $c['priority'] == '' ? 'Not set' : htmlspecialchars($c['priority']); ?>

                            &nbsp;&nbsp;

                            <strong>Deadline:</strong>
                            <?php if ($c['deadline'] == ''): ?>
                                Not set
                            <?php else: ?>
                                <?php echo date("M d, Y", strtotime($c['deadline'])); ?>

                                <?php if ($c['deadline'] < date("Y-m-d") && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                                    <span class="badge bg-danger">Overdue</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </p>

                        <p class="dept-reference">
                            Reference No.: <?php echo htmlspecialchars($c['reference_no']); ?>
                        </p>

                    </div>
                </div>

                <!-- BOTTOM ACTION -->
                <?php if ($c['assigned_to'] == $_SESSION['ID'] && $c['status'] != 'Resolved' && $c['status'] != 'Rejected'): ?>
                    <div class="dept-card-actions">
                        <form method="post" action="manage_edit_complaints.php">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="manage_id" value="<?php echo $c['ID']; ?>">
                            <button type="submit" class="btn btn-primary btn-lg">
                                Manage
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <!-- LIGHTBOX -->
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>
</body>


</html>