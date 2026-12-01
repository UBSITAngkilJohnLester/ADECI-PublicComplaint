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

if (!isset($_SESSION['ID']) || $account['status'] != 'health_officer') {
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

// number of complaints per status (this department only)
$counts = ['Pending' => 0, 'Under Investigation' => 0, 'Action Taken' => 0, 'Resolved' => 0, 'Rejected' => 0];
$prep = $pdo->prepare("SELECT status, COUNT(*) AS total FROM complaints WHERE department = :department GROUP BY status");
$prep->execute([":department" => $department]);
foreach ($prep->fetchAll() as $r) {
    if (isset($counts[$r['status']])) {
        $counts[$r['status']] = $r['total'];
    }
}
$total = array_sum($counts);

// complaints per category (only categories that have at least 1 complaint)
$prep = $pdo->prepare("SELECT categories.category, COUNT(complaints.ID) AS total
    FROM categories
    LEFT JOIN complaints ON complaints.category = categories.category AND complaints.department = :department1
    WHERE categories.department = :department2
    GROUP BY categories.category
    HAVING COUNT(complaints.ID) > 0
    ORDER BY categories.category");
$prep->execute([":department1" => $department, ":department2" => $department]);
$byCategory = $prep->fetchAll();

// feedback summary (only feedback on this department's complaints)
$prep = $pdo->prepare("SELECT COUNT(*) AS total,
        ROUND(AVG(feedback.satisfaction_rating), 1) AS overall,
        SUM(feedback.resolution_status = 'yes') AS resolved_yes,
        SUM(feedback.resolution_status = 'no') AS resolved_no
    FROM feedback
    JOIN complaints ON feedback.complaint_id = complaints.ID
    WHERE complaints.department = :department");
$prep->execute([":department" => $department]);
$fb = $prep->fetch();

// the 5 newest complaints
$prep = $pdo->prepare("SELECT reference_no, category, status, date_submitted
    FROM complaints
    WHERE department = :department
    ORDER BY ID DESC
    LIMIT 5");
$prep->execute([":department" => $department]);
$latest = $prep->fetchAll();

// complaints the citizen says were NOT really resolved (reopened, still open)
$prep = $pdo->prepare("SELECT complaints.reference_no, complaints.category, feedback.date_submitted
    FROM feedback
    JOIN complaints ON feedback.complaint_id = complaints.ID
    WHERE complaints.department = :department AND feedback.resolution_status = 'no'
    AND complaints.status NOT IN ('Resolved', 'Rejected')
    ORDER BY feedback.date_submitted DESC");
$prep->execute([":department" => $department]);
$notResolved = $prep->fetchAll();

// colors for the rows in the Complaints card
$rows = [
    ['Total complaints', $total, 'var(--navy, #0b2a5b)'],
    ['Pending', $counts['Pending'], 'var(--gold, #f1b600)'],
    ['Under investigation', $counts['Under Investigation'], 'var(--sky, #8ec9e6)'],
    ['Action taken', $counts['Action Taken'], 'var(--slate, #5b6b82)'],
    ['Resolved', $counts['Resolved'], 'var(--green, #2e7d4f)'],
    ['Rejected', $counts['Rejected'], 'var(--red, #b3261e)']
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/barangay.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
    <style>
        /* use the whole width of the screen (the shared .wide class stops at 1200px) */
        .page-wrap.wide { max-width: none; }

        /* 3 columns: Complaints summary (left) | Feedback + Latest complaints | Category (right) */
        .dash-grid { display: grid; grid-template-columns: 400px minmax(0, 1fr) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        .dash-side { grid-column: 1; grid-row: 1; }
        .dash-mid { grid-column: 2; grid-row: 1; }
        .dash-cat { grid-column: 3; grid-row: 1; }
        .dash-cat, .dash-mid { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
        .dash-grid .card { margin-bottom: 0; }

        /* one row per status: label on the left, number on the right, colored edge */
        .side-stat {
            display: flex; justify-content: space-between; align-items: center; gap: 1rem;
            padding: .6rem 1rem; margin-bottom: .6rem;
            background: #f8f6f0; border-left: 6px solid var(--navy);
            border-radius: 8px;
        }
        .side-stat span { font-size: 1.15rem; font-weight: 600; color: var(--navy); }
        .side-stat strong { font-size: 1.9rem; line-height: 1; color: var(--navy); }
        .side-buttons { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--line); }
        .side-buttons .btn { display: flex; width: fit-content; margin-bottom: .7rem; }

        @media (max-width: 1500px) {
            .dash-grid { grid-template-columns: 380px minmax(0, 1fr); }
            .dash-side { grid-column: 1; grid-row: 1 / span 2; }
            .dash-mid { grid-column: 2; grid-row: 1; }
            .dash-cat { grid-column: 2; grid-row: 2; }
        }
        @media (max-width: 1100px) {
            .dash-grid { grid-template-columns: minmax(0, 1fr); }
            .dash-side, .dash-mid, .dash-cat { grid-column: 1; grid-row: auto; }
            .dash-side { order: -1; } /* on small screens the numbers come first */
            .dash-cat { order: 1; }
        }
    </style>
</head>
<body>
<?php $pageWidth = 'wide'; require_once "sidebar.php"; ?>
    <div class="container-fluid p-4">

        <h1>Dashboard</h1>

        <?php if (count($notResolved) > 0): ?>
            <div class="alert alert-danger mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <strong>Citizen says not resolved: <?php echo count($notResolved); ?> complaint<?php echo count($notResolved) > 1 ? 's were' : ' was'; ?> reopened</strong>
                    <a href="complaints.php" class="btn btn-danger btn-sm">Go to Complaints</a>
                </div>
                <table class="table table-sm table-bordered bg-white mb-0 text-center">
                    <tr>
                        <th>Reference No.</th>
                        <th>Category</th>
                        <th>Reported</th>
                    </tr>
                    <?php foreach ($notResolved as $n): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($n['reference_no']); ?></td>
                            <td><?php echo htmlspecialchars($n['category']); ?></td>
                            <td><?php echo date("M d, Y", strtotime($n['date_submitted'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>

        <div class="dash-grid">

            <div class="card p-3 dash-side">
                <h3 class="mt-0">Complaints</h3>
                <?php foreach ($rows as $r): ?>
                    <div class="side-stat" style="border-left-color: <?php echo $r[2]; ?>;">
                        <span><?php echo $r[0]; ?></span>
                        <strong><?php echo $r[1]; ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="side-buttons">
                    <a href="complaints.php" class="btn btn-primary btn-lg">See all complaints</a>
                    <a href="feedback.php" class="btn btn-primary btn-lg">See all feedback</a>
                </div>
            </div>

            <div class="dash-mid">
                <div class="card p-3">
                    <h3 class="mt-0">Citizen Feedback</h3>
                    <div class="stat-row"><span>Feedback received</span><strong><?php echo $fb['total']; ?></strong></div>
                    <div class="stat-row"><span>Overall rating (out of 5)</span><strong><?php echo $fb['overall'] ?? '-'; ?></strong></div>
                    <div class="stat-row"><span>Said it was resolved</span><strong><?php echo $fb['resolved_yes'] ?? 0; ?></strong></div>
                    <div class="stat-row"><span>Said it was not resolved</span><strong><?php echo $fb['resolved_no'] ?? 0; ?></strong></div>
                </div>

                <div class="card p-3 dash-latest">
                    <h3 class="mt-0">Latest Complaints</h3>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle text-center mb-0">
                            <tr>
                                <th>Reference No.</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                            <?php if (count($latest) == 0): ?>
                                <tr>
                                    <td colspan="4">No complaints yet.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($latest as $l): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($l['reference_no']); ?></td>
                                    <td><?php echo htmlspecialchars($l['category']); ?></td>
                                    <td><span class="badge fs-6 <?php echo $badge[$l['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
                                    <td><?php echo date("M d, Y", strtotime($l['date_submitted'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>

            <div class="dash-cat">
                <div class="card p-3">
                    <h3 class="mt-0">Complaints by Category</h3>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered text-center mb-0">
                            <tr>
                                <th>Category</th>
                                <th>Complaints</th>
                            </tr>
                            <?php if (count($byCategory) == 0): ?>
                                <tr>
                                    <td colspan="2">No complaints yet.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($byCategory as $cat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cat['category']); ?></td>
                                    <td><?php echo $cat['total']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
<?php require_once "sidebar_end.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>