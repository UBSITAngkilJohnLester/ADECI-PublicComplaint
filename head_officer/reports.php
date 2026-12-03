<?php
session_start();
require_once "../dbconn.php";

<<<<<<< HEAD
$prep = $pdo->prepare("SELECT status FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$account = $prep->fetch();

if (!isset($_SESSION['ID']) || $account['status'] != 'barangay_captain') {
=======
if (!isset($_SESSION['ID'])) {
>>>>>>> a95888459beb3014900f2a81a1f0aa23bd98f0ea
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

$responseColumn = "date_responded";

$check = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS
	WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'complaints' AND COLUMN_NAME = ?");
$check->execute([$responseColumn]);
$hasResponse = $check->fetch() !== false;

// ---------- Filters: period + department ----------
$prep = $pdo->prepare("SELECT DISTINCT department FROM categories ORDER BY department");
$prep->execute();
$deptList = $prep->fetchAll(PDO::FETCH_COLUMN);

$period = $_GET['period'] ?? 'all';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$deptFilter = $_GET['department'] ?? '';
if (!in_array($deptFilter, $deptList)) {
	$deptFilter = '';
}

$start = null;
$end = null;
if ($period == 'this_month') {
	$start = date('Y-m-01');
	$end = date('Y-m-t');
} elseif ($period == 'last_month') {
	$start = date('Y-m-01', strtotime('first day of last month'));
	$end = date('Y-m-t', strtotime('first day of last month'));
} elseif ($period == 'custom') {
	if (strtotime($from)) {
		$start = date('Y-m-d', strtotime($from));
	}
	if (strtotime($to)) {
		$end = date('Y-m-d', strtotime($to));
	}
} else {
	$period = 'all';
}

// pieces of SQL that the queries below reuse
$dateSql = "";
$dateParams = [];
if ($start !== null) {
	$dateSql .= " AND c.date_submitted >= :start";
	$dateParams[':start'] = $start . " 00:00:00";
}
if ($end !== null) {
	$dateSql .= " AND c.date_submitted <= :end";
	$dateParams[':end'] = $end . " 23:59:59";
}

$deptJoinSql = "";
$deptWhereSql = "";
$deptParams = [];
if ($deptFilter != '') {
	$deptJoinSql = " WHERE d.department = :dept";
	$deptWhereSql = " AND c.department = :dept";
	$deptParams[':dept'] = $deptFilter;
}

// ---------- Resolution rate by department ----------
$prep = $pdo->prepare("SELECT d.department,
		COUNT(c.ID) AS total,
		COALESCE(SUM(c.status = 'Resolved'), 0) AS resolved,
		ROUND(100 * SUM(c.status = 'Resolved') / NULLIF(COUNT(c.ID), 0), 1) AS rate
	FROM (SELECT DISTINCT department FROM categories) d
	LEFT JOIN complaints c ON c.department = d.department" . $dateSql . $deptJoinSql . "
	GROUP BY d.department
	ORDER BY d.department");
$prep->execute($dateParams + $deptParams);
$rates = $prep->fetchAll();

// ---------- Average response time ----------
$overall = null;
$responses = [];
if ($hasResponse) {
	$prep = $pdo->prepare("SELECT ROUND(AVG(TIMESTAMPDIFF(MINUTE, c.date_submitted, c.`$responseColumn`)) / 60, 1) AS hrs
		FROM complaints c
		WHERE c.`$responseColumn` IS NOT NULL" . $dateSql . $deptWhereSql);
	$prep->execute($dateParams + $deptParams);
	$overall = $prep->fetch()['hrs'];

	$prep = $pdo->prepare("SELECT d.department,
			COUNT(c.`$responseColumn`) AS answered,
			ROUND(AVG(TIMESTAMPDIFF(MINUTE, c.date_submitted, c.`$responseColumn`)) / 60, 1) AS hrs
		FROM (SELECT DISTINCT department FROM categories) d
		LEFT JOIN complaints c ON c.department = d.department" . $dateSql . $deptJoinSql . "
		GROUP BY d.department
		ORDER BY d.department");
	$prep->execute($dateParams + $deptParams);
	$responses = $prep->fetchAll();
}

// text shown under the title, e.g. "Nov 01, 2026 to Nov 30, 2026 | All departments"
if ($start === null && $end === null) {
	$periodLabel = "All time";
} else {
	$periodLabel = ($start ? date("M d, Y", strtotime($start)) : "Beginning") . " to " . ($end ? date("M d, Y", strtotime($end)) : "Today");
}
$deptLabel = $deptFilter == '' ? "All departments" : $deptFilter;

// name printed under "Prepared by"
$prep = $pdo->prepare("SELECT firstname, lastname FROM accounts WHERE ID = ?");
$prep->execute([$_SESSION['ID']]);
$me = $prep->fetch();
$preparedBy = trim($me['firstname'] . ' ' . $me['lastname']);

// per-department numbers for the printed report
$prep = $pdo->prepare("SELECT d.department, ROUND(AVG(f.satisfaction_rating), 1) AS satisfaction
	FROM (SELECT DISTINCT department FROM categories) d
	LEFT JOIN complaints c ON c.department = d.department" . $dateSql . "
	LEFT JOIN feedback f ON f.complaint_id = c.ID" . $deptJoinSql . "
	GROUP BY d.department");
$prep->execute($dateParams + $deptParams);
$satBy = [];
foreach ($prep->fetchAll() as $r) {
	$satBy[$r['department']] = $r['satisfaction'];
}
$respBy = [];
foreach ($responses as $r) {
	$respBy[$r['department']] = $r['hrs'];
}

// file name suggested when saving as PDF, e.g.
// Barangay-Camp-7_Service-Report_2026-11-01_to_2026-11-30_Environment_generated-2026-11-30
$periodSlug = ($start === null && $end === null) ? "All-Time" : (($start ?: "Start") . "_to_" . ($end ?: date('Y-m-d')));
$deptSlug = $deptFilter == '' ? "All-Departments" : trim(preg_replace('/[^A-Za-z0-9]+/', '-', $deptFilter), '-');
$fileTitle = "Barangay-Camp-7_Service-Report_" . $periodSlug . "_" . $deptSlug . "_generated-" . date('Y-m-d');

// ---------- Summary numbers ----------
function formatHours($hours)
{
	if ($hours === null) {
		return '-';
	}
	$minutes = round((float)$hours * 60);
	if ($minutes < 60) {
		return $minutes . "m";
	}
	$days = floor($minutes / 1440);
	$hrs = floor(($minutes % 1440) / 60);
	if ($days > 0) {
		return $days . "d " . $hrs . "h";
	}
	return $hrs . "h " . ($minutes % 60) . "m";
}

$prep = $pdo->prepare("SELECT COUNT(*) AS total,
		COALESCE(SUM(c.status = 'Resolved'), 0) AS resolved,
		ROUND(AVG(TIMESTAMPDIFF(MINUTE, c.date_submitted, c.date_resolved)) / 60, 1) AS avg_resolution
	FROM complaints c
	WHERE 1 = 1" . $dateSql . $deptWhereSql);
$prep->execute($dateParams + $deptParams);
$summary = $prep->fetch();
$summaryRate = $summary['total'] > 0 ? round(100 * $summary['resolved'] / $summary['total'], 1) : null;

// ---------- Complaints by category ----------
$prep = $pdo->prepare("SELECT c.department, c.category, COUNT(*) AS total
	FROM complaints c
	WHERE 1 = 1" . $dateSql . $deptWhereSql . "
	GROUP BY c.department, c.category
	ORDER BY total DESC, c.category");
$prep->execute($dateParams + $deptParams);
$categories = $prep->fetchAll();

// ---------- Citizen feedback summary ----------
$prep = $pdo->prepare("SELECT COUNT(f.ID) AS total,
		ROUND(AVG(f.satisfaction_rating), 1) AS overall,
		ROUND(AVG(f.timeliness), 1) AS timeliness,
		ROUND(AVG(f.professionalism), 1) AS professionalism,
		ROUND(AVG(f.communication), 1) AS communication,
		COALESCE(SUM(f.resolution_status = 'yes'), 0) AS resolved_yes,
		COALESCE(SUM(f.resolution_status = 'no'), 0) AS resolved_no
	FROM feedback f
	JOIN complaints c ON f.complaint_id = c.ID
	WHERE 1 = 1" . $dateSql . $deptWhereSql);
$prep->execute($dateParams + $deptParams);
$fb = $prep->fetch();

?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Reports and Analytics</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
	<link rel="stylesheet" href="../assets/css/barangay.css">
	<link rel="stylesheet" href="../assets/css/sidebar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/sidebar.css'); ?>">
	<style>
		/* summary panel on the right, tables on the left */
		.report-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 1.5rem; align-items: start; }
		.report-main { grid-column: 1; grid-row: 1; }
		.report-summary { grid-column: 2; grid-row: 1; position: sticky; top: 1rem; background: #fff; border: 1px solid var(--line); border-top: 5px solid var(--navy); border-radius: 10px; box-shadow: var(--shadow); padding: 1rem 1.25rem; }
		.sum-item { display: flex; flex-direction: column; padding: .85rem 0; border-bottom: 1px solid var(--line-soft); }
		.sum-item:last-child { border-bottom: 0; }
		.sum-label { font-size: 1.1rem; font-weight: 600; color: var(--navy); }
		.sum-value { font-family: var(--font-heading); font-size: 2.3rem; font-weight: 900; line-height: 1.25; color: var(--navy); }
		.sum-note { font-size: 1rem; color: var(--muted); }
		@media (max-width: 1199px) {
			.report-layout { display: block; }
			.report-summary { position: static; margin-bottom: 1.5rem; }
		}

		h2.no-accent { border-left: 0 !important; padding-left: 0 !important; }
		h2.no-accent::before,
		h2.no-accent::after { display: none !important; content: none !important; }

		/* ---- Print / Save as PDF ---- */
		.print-frame { display: none; }

		@media print {
			/* margin 0 also removes the browser's own header/footer (page title + web address) */
			@page { margin: 0; }
			html, body { background: #fff !important; }
			body { margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: economy; print-color-adjust: economy; }
			.layout, .topbar, .backdrop { display: none !important; }

			/* page frame built from divs (not a <table>) so the site theme cannot style it.
			   The head/foot groups repeat on every page and act as the page margins. */
			body > .print-frame { display: table !important; width: 100%; margin: 0 !important; }
			.pf-head { display: table-header-group; }
			.pf-body { display: table-row-group; }
			.pf-foot { display: table-footer-group; }
			.frame-space { height: 14mm; }

			/* the printed report: plain black and white, !important so the site theme cannot leak in */
			.report { padding: 0 16mm; font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; line-height: 1.35; }
			.report, .report * { color: #000 !important; background: none !important; box-shadow: none !important; }
			.report-head { text-align: center; margin-bottom: 4mm; padding-bottom: 3mm; border-bottom: 2px solid #000; }
			.report-head .org { font-size: 11pt; letter-spacing: 1px; }
			.report-head .title { font-size: 17pt; font-weight: bold; margin: 1mm 0 2mm; }
			.report-head .meta { font-size: 9.5pt; }
			.report .section { break-inside: avoid; }
			.report h3 { font-family: inherit !important; font-size: 11.5pt !important; font-weight: bold !important; margin: 4mm 0 2mm !important; padding: 0 !important; border: 0 !important; }
			.report table.rt { width: 100% !important; max-width: none !important; margin: 0 0 2mm !important; border: 0 !important; border-radius: 0 !important; border-collapse: collapse !important; border-spacing: 0 !important; }
			.report table.rt th, .report table.rt td { font-family: inherit !important; border: 1px solid #555 !important; padding: 1px 6px !important; font-size: 10pt !important; font-weight: normal !important; letter-spacing: 0 !important; text-transform: none !important; white-space: normal !important; text-align: left !important; vertical-align: top !important; }
			.report table.rt th { font-weight: bold !important; }
			.report table.rt .num { text-align: right !important; }
			.signature { margin-top: 8mm; width: 70mm; break-inside: avoid; }
			.signature .line { border-top: 1px solid #000; padding-top: 1mm; }
		}
	</style>
</head>

<body>
<?php $pageWidth = 'wide'; require_once "sidebar.php"; ?>

	<div class="container-fluid p-4">
		<h1>Reports and Analytics</h1>

		<form method="get" class="row g-2 align-items-end mb-3">
			<div class="col-auto">
				<label class="form-label mb-0">Period</label>
				<select name="period" id="period" class="form-select" onchange="toggleCustomDates()">
					<option value="all" <?php if ($period == 'all') echo 'selected'; ?>>All time</option>
					<option value="this_month" <?php if ($period == 'this_month') echo 'selected'; ?>>This month</option>
					<option value="last_month" <?php if ($period == 'last_month') echo 'selected'; ?>>Last month</option>
					<option value="custom" <?php if ($period == 'custom') echo 'selected'; ?>>Custom dates</option>
				</select>
			</div>
			<div class="col-auto custom-dates">
				<label class="form-label mb-0">From</label>
				<input type="date" name="from" class="form-control" value="<?php echo htmlspecialchars($from); ?>">
			</div>
			<div class="col-auto custom-dates">
				<label class="form-label mb-0">To</label>
				<input type="date" name="to" class="form-control" value="<?php echo htmlspecialchars($to); ?>">
			</div>
			<div class="col-auto">
				<label class="form-label mb-0">Department</label>
				<select name="department" class="form-select">
					<option value="">All departments</option>
					<?php foreach ($deptList as $d): ?>
						<option value="<?php echo htmlspecialchars($d); ?>" <?php if ($deptFilter == $d) echo 'selected'; ?>><?php echo htmlspecialchars($d); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-primary">Apply</button>
				<a href="reports.php" class="btn btn-outline-secondary">Reset</a>
				<button type="button" class="btn btn-success" onclick="window.print()">Print / Save as PDF</button>
			</div>
		</form>

		<script>
			function toggleCustomDates() {
				var show = document.getElementById('period').value == 'custom';
				document.querySelectorAll('.custom-dates').forEach(function (el) {
					el.style.display = show ? '' : 'none';
				});
			}
			toggleCustomDates();
		</script>

		<div class="screen-only">
		<p class="text-muted mb-3">Showing: <?php echo htmlspecialchars($periodLabel); ?> | <?php echo htmlspecialchars($deptLabel); ?></p>

		<div class="report-layout">
		<aside class="report-summary">
			<h3 class="mt-0 mb-1">Summary</h3>
			<div class="sum-item">
				<span class="sum-label">Total complaints</span>
				<span class="sum-value"><?php echo $summary['total']; ?></span>
			</div>
			<div class="sum-item">
				<span class="sum-label">Resolved</span>
				<span class="sum-value"><?php echo $summary['resolved']; ?></span>
				<span class="sum-note"><?php echo $summaryRate === null ? '-' : $summaryRate . '% resolution rate'; ?></span>
			</div>
			<div class="sum-item">
				<span class="sum-label">Average response time</span>
				<span class="sum-value"><?php echo formatHours($overall); ?></span>
			</div>
			<div class="sum-item">
				<span class="sum-label">Average resolution time</span>
				<span class="sum-value"><?php echo formatHours($summary['avg_resolution']); ?></span>
			</div>
		</aside>

		<div class="report-main">

		<!-- Resolution rate by department -->
		<h3 class="mb-3">Resolution Rate by Department</h3>
		<div class="mb-4">
			<table class="table table-striped table-hover table-bordered text-center">
				<tr>
					<th>Department</th>
					<th>Total Complaints</th>
					<th>Resolved</th>
					<th>Resolution Rate</th>
				</tr>
				<?php if (count($rates) == 0): ?>
					<tr>
						<td colspan="4">No departments yet.</td>
					</tr>
				<?php endif; ?>
				<?php foreach ($rates as $r): ?>
					<tr>
						<td><?php echo htmlspecialchars($r['department']); ?></td>
						<td><?php echo $r['total']; ?></td>
						<td><?php echo $r['resolved']; ?></td>
						<td><?php echo $r['rate'] === null ? '-' : $r['rate'] . '%'; ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>

		<!-- Average response time by department -->
		<h3 class="mb-3">Average Response Time</h3>
		<?php if (!$hasResponse): ?>
			<div class="alert alert-warning">
				Not available yet. This needs Task 6.1 (the complaints column that records when staff first respond).
				Once it is added, set <code>$responseColumn</code> at the top of this file to its name.
			</div>
		<?php else: ?>
			<div class="mb-4">
				<table class="table table-striped table-hover table-bordered text-center">
					<tr>
						<th>Department</th>
						<th>Complaints Responded To</th>
						<th>Average Response Time</th>
					</tr>
					<?php foreach ($responses as $r): ?>
						<tr>
							<td><?php echo htmlspecialchars($r['department']); ?></td>
							<td><?php echo $r['answered']; ?></td>
							<td><?php echo $r['hrs'] === null ? '-' : $r['hrs'] . ' hours'; ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
		<?php endif; ?>

		<!-- Complaints by category -->
		<h3 class="mb-3 mt-5">Complaints by Category</h3>
		<div class="mb-4">
			<table class="table table-striped table-hover table-bordered text-center">
				<tr>
					<th>Category</th>
					<th>Department</th>
					<th>Complaints</th>
					<th>Share</th>
				</tr>
				<?php if (count($categories) == 0): ?>
					<tr>
						<td colspan="4">No complaints for this filter.</td>
					</tr>
				<?php endif; ?>
				<?php foreach ($categories as $cat): ?>
					<tr>
						<td><?php echo htmlspecialchars($cat['category']); ?></td>
						<td><?php echo htmlspecialchars($cat['department']); ?></td>
						<td><?php echo $cat['total']; ?></td>
						<td><?php echo round(100 * $cat['total'] / $summary['total'], 1); ?>%</td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>

		<!-- Citizen feedback -->
		<h3 class="mb-3 mt-5">Citizen Feedback</h3>
		<div class="mb-4">
			<table class="table table-striped table-bordered">
				<tr>
					<th>Total Feedback Received</th>
					<td class="text-center"><?php echo $fb['total']; ?></td>
				</tr>
				<tr>
					<th>Overall Satisfaction (out of 5)</th>
					<td class="text-center"><?php echo $fb['overall'] ?? '-'; ?></td>
				</tr>
				<tr>
					<th>Timeliness</th>
					<td class="text-center"><?php echo $fb['timeliness'] ?? '-'; ?></td>
				</tr>
				<tr>
					<th>Professionalism</th>
					<td class="text-center"><?php echo $fb['professionalism'] ?? '-'; ?></td>
				</tr>
				<tr>
					<th>Communication</th>
					<td class="text-center"><?php echo $fb['communication'] ?? '-'; ?></td>
				</tr>
				<tr>
					<th>Marked as resolved: Yes</th>
					<td class="text-center"><?php echo $fb['resolved_yes']; ?></td>
				</tr>
				<tr>
					<th>Marked as resolved: No</th>
					<td class="text-center"><?php echo $fb['resolved_no']; ?></td>
				</tr>
			</table>
		</div>
		</div>
		</div>
		</div>
	</div>

	<!-- ===== PRINT VERSION: plain black-and-white report, only visible when printing ===== -->
<?php require_once "sidebar_end.php"; ?>

	<div class="print-frame">
		<div class="pf-head"><div class="frame-space"></div></div>
		<div class="pf-body">
			<div class="report">

				<div class="report-head">
					<div class="org">BARANGAY CAMP 7</div>
					<div class="title">SERVICE MONITORING REPORT</div>
					<div class="meta">Period: <?php echo htmlspecialchars($periodLabel); ?> &nbsp;|&nbsp; Department: <?php echo htmlspecialchars($deptLabel); ?></div>
					<div class="meta">Generated: <?php echo date("M d, Y h:i A"); ?> &nbsp;|&nbsp; Prepared by: <?php echo htmlspecialchars($preparedBy); ?></div>
				</div>

				<div class="section">
					<h3>1. Summary</h3>
					<table class="rt">
						<tr>
							<th>Total complaints</th>
							<td class="num"><?php echo $summary['total']; ?></td>
						</tr>
						<tr>
							<th>Resolved</th>
							<td class="num"><?php echo $summary['resolved']; ?><?php echo $summaryRate === null ? '' : ' (' . $summaryRate . '%)'; ?></td>
						</tr>
						<tr>
							<th>Average response time</th>
							<td class="num"><?php echo formatHours($overall); ?></td>
						</tr>
						<tr>
							<th>Average resolution time</th>
							<td class="num"><?php echo formatHours($summary['avg_resolution']); ?></td>
						</tr>
					</table>
				</div>

				<div class="section">
					<h3>2. Department Performance</h3>
					<table class="rt">
						<tr>
							<th>Department</th>
							<th class="num">Total</th>
							<th class="num">Resolved</th>
							<th class="num">Rate</th>
							<th class="num">Avg Response</th>
							<th class="num">Avg Satisfaction (of 5)</th>
						</tr>
						<?php if (count($rates) == 0): ?>
							<tr>
								<td colspan="6">No data for this filter.</td>
							</tr>
						<?php endif; ?>
						<?php foreach ($rates as $r): ?>
							<tr>
								<td><?php echo htmlspecialchars($r['department']); ?></td>
								<td class="num"><?php echo $r['total']; ?></td>
								<td class="num"><?php echo $r['resolved']; ?></td>
								<td class="num"><?php echo $r['rate'] === null ? '-' : $r['rate'] . '%'; ?></td>
								<td class="num"><?php echo formatHours($respBy[$r['department']] ?? null); ?></td>
								<td class="num"><?php echo $satBy[$r['department']] ?? '-'; ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>

				<div class="section">
					<h3>3. Complaints by Category</h3>
					<table class="rt">
						<tr>
							<th>Category</th>
							<th>Department</th>
							<th class="num">Complaints</th>
							<th class="num">Share</th>
						</tr>
						<?php if (count($categories) == 0): ?>
							<tr>
								<td colspan="4">No complaints for this filter.</td>
							</tr>
						<?php endif; ?>
						<?php foreach ($categories as $cat): ?>
							<tr>
								<td><?php echo htmlspecialchars($cat['category']); ?></td>
								<td><?php echo htmlspecialchars($cat['department']); ?></td>
								<td class="num"><?php echo $cat['total']; ?></td>
								<td class="num"><?php echo round(100 * $cat['total'] / $summary['total'], 1); ?>%</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>

				<div class="section">
					<h3>4. Citizen Feedback</h3>
					<table class="rt">
						<tr>
							<th>Feedback received</th>
							<td class="num"><?php echo $fb['total']; ?></td>
						</tr>
						<tr>
							<th>Overall satisfaction (out of 5)</th>
							<td class="num"><?php echo $fb['overall'] ?? '-'; ?></td>
						</tr>
						<tr>
							<th>Timeliness (out of 5)</th>
							<td class="num"><?php echo $fb['timeliness'] ?? '-'; ?></td>
						</tr>
						<tr>
							<th>Professionalism (out of 5)</th>
							<td class="num"><?php echo $fb['professionalism'] ?? '-'; ?></td>
						</tr>
						<tr>
							<th>Communication (out of 5)</th>
							<td class="num"><?php echo $fb['communication'] ?? '-'; ?></td>
						</tr>
						<tr>
							<th>Citizens who said the issue was resolved</th>
							<td class="num"><?php echo $fb['resolved_yes']; ?></td>
						</tr>
						<tr>
							<th>Citizens who said it was not resolved</th>
							<td class="num"><?php echo $fb['resolved_no']; ?></td>
						</tr>
					</table>
				</div>

				<div class="signature">
					<div class="line"><strong><?php echo htmlspecialchars($preparedBy); ?></strong><br>Barangay Captain</div>
				</div>

			</div>
		</div>
		<div class="pf-foot"><div class="frame-space"></div></div>
	</div>

	<script>
		// the browser uses the page title as the default PDF file name
		var originalTitle = document.title;
		window.addEventListener('beforeprint', function () {
			document.title = <?php echo json_encode($fileTitle); ?>;
		});
		window.addEventListener('afterprint', function () {
			document.title = originalTitle;
		});
	</script>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>

</html>