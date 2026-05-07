<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdminLogin();

$pdo = getDBConnection();
$admin_id = $_SESSION['admin_id'];

// Date range filter
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Fetch fund requests
$sql_fr = "
    SELECT fr.*, 
           s.matric_number, s.university, s.level,
           u.full_name as student_name
    FROM fund_requests fr
    JOIN students s ON fr.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE 1=1
";
$params_fr = [];
if (!empty($date_from)) {
    $sql_fr .= " AND fr.created_at >= ?";
    $params_fr[] = $date_from . ' 00:00:00';
}
if (!empty($date_to)) {
    $sql_fr .= " AND fr.created_at <= ?";
    $params_fr[] = $date_to . ' 23:59:59';
}
$sql_fr .= " ORDER BY fr.created_at DESC";
$stmt = $pdo->prepare($sql_fr);
$stmt->execute($params_fr);
$requests = $stmt->fetchAll();

// Fetch donations
$sql_don = "
    SELECT d.*, 
           fr.title as request_title,
           u.full_name as donor_user_name
    FROM donations d
    LEFT JOIN fund_requests fr ON d.fund_request_id = fr.id
    LEFT JOIN users u ON d.donor_id = u.id
    WHERE 1=1
";
$params_don = [];
if (!empty($date_from)) {
    $sql_don .= " AND d.created_at >= ?";
    $params_don[] = $date_from . ' 00:00:00';
}
if (!empty($date_to)) {
    $sql_don .= " AND d.created_at <= ?";
    $params_don[] = $date_to . ' 23:59:59';
}
$sql_don .= " ORDER BY d.created_at DESC";
$stmt = $pdo->prepare($sql_don);
$stmt->execute($params_don);
$donations = $stmt->fetchAll();

// Handle Export CSV
if ($export === 'requests') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="fund_requests_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Student', 'Matric', 'University', 'Title', 'Amount Needed', 'Amount Raised', 'Status', 'Date']);
    foreach ($requests as $r) {
        fputcsv($out, [$r['id'], $r['student_name'], $r['matric_number'], $r['university'], $r['title'], $r['amount_needed'], $r['amount_raised'], $r['status'], $r['created_at']]);
    }
    fclose($out);
    exit();
}

if ($export === 'donations') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="donations_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Campaign', 'Donor', 'Amount', 'Ref', 'Date']);
    foreach ($donations as $d) {
        fputcsv($out, [$d['id'], $d['request_title'], $d['donor_name'] ?: 'Anonymous', $d['amount'], $d['transaction_ref'], $d['created_at']]);
    }
    fclose($out);
    exit();
}

// Calculate Summary
$total_amount = 0;
foreach ($donations as $d) $total_amount += $d['amount'];
$approved_count = 0;
foreach ($requests as $r) if ($r['status'] === 'approved') $approved_count++;
$success_rate = count($requests) > 0 ? round(($approved_count / count($requests)) * 100) : 0;

$page_title = 'System Reports';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>

    <main class="container py-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
            <div>
                <h1 class="fw-bold tracking-tight mb-1">System Reports</h1>
                <p class="text-body-secondary mb-0">Analyze platform activity and financial performance.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'donations'])); ?>" class="btn btn-outline-secondary rounded-3 d-flex align-items-center gap-2 px-3 fw-bold small">
                    <i data-lucide="download" style="width: 14px;"></i> Export Donations
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'requests'])); ?>" class="btn btn-outline-secondary rounded-3 d-flex align-items-center gap-2 px-3 fw-bold small">
                    <i data-lucide="download" style="width: 14px;"></i> Export Requests
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm rounded-4 mb-5">
            <div class="card-body p-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-md-4 col-lg-3">
                        <label for="date_from" class="form-label small fw-bold text-body-secondary uppercase">From Date</label>
                        <input type="date" class="form-control rounded-3" id="date_from" name="date_from" value="<?php echo e($date_from); ?>">
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label for="date_to" class="form-label small fw-bold text-body-secondary uppercase">To Date</label>
                        <input type="date" class="form-control rounded-3" id="date_to" name="date_to" value="<?php echo e($date_to); ?>">
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-3 fw-bold">Filter</button>
                    </div>
                    <div class="col-lg-2">
                        <a href="/fundraiser/admin/reports.php" class="btn btn-link text-decoration-none small fw-bold">Clear All</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                    <p class="text-body-secondary small mb-1 fw-bold uppercase">Total Volume</p>
                    <h2 class="fw-bold mb-0 text-primary"><?php echo formatNaira($total_amount); ?></h2>
                    <p class="small text-muted mt-2 mb-0">Received across <?php echo count($donations); ?> donations</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                    <p class="text-body-secondary small mb-1 fw-bold uppercase">Request Activity</p>
                    <h2 class="fw-bold mb-0"><?php echo count($requests); ?></h2>
                    <p class="small text-muted mt-2 mb-0"><?php echo $approved_count; ?> campaigns approved so far</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                    <p class="text-body-secondary small mb-1 fw-bold uppercase">Approval Rate</p>
                    <h2 class="fw-bold mb-0 <?php echo $success_rate > 50 ? 'text-success' : 'text-warning'; ?>"><?php echo $success_rate; ?>%</h2>
                    <p class="small text-muted mt-2 mb-0">Percentage of vetted campaigns</p>
                </div>
            </div>
        </div>

        <!-- Detailed Tables -->
        <div class="row g-5">
            <!-- Donations Table -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-4 px-4 border-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Donation History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-body-secondary bg-opacity-50">
                                    <tr>
                                        <th class="ps-4 py-3 small fw-bold uppercase border-0">Donor</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Campaign</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Amount</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Reference</th>
                                        <th class="pe-4 py-3 text-end border-0">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if (empty($donations)): ?>
                                        <tr><td colspan="5" class="text-center py-5 text-muted italic">No donations recorded in this range.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($donations as $d): ?>
                                            <tr>
                                                <td class="ps-4 py-4 fw-bold small">
                                                    <?php echo e($d['donor_name'] ?: ($d['donor_email'] ?: 'Anonymous')); ?>
                                                    <?php if($d['is_anonymous']): ?><span class="badge bg-light text-muted ms-1" style="font-size: 0.6rem;">Anon</span><?php endif; ?>
                                                </td>
                                                <td class="py-4 small line-clamp-1"><?php echo e($d['request_title']); ?></td>
                                                <td class="py-4 fw-bold text-success"><?php echo formatNaira($d['amount']); ?></td>
                                                <td class="py-4 small font-monospace text-muted"><?php echo e($d['transaction_ref']); ?></td>
                                                <td class="pe-4 py-4 text-end small"><?php echo date('M d, Y', strtotime($d['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Requests Table -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-4 px-4 border-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Request Log</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-body-secondary bg-opacity-50">
                                    <tr>
                                        <th class="ps-4 py-3 small fw-bold uppercase border-0">Student</th>
                                        <th class="py-3 small fw-bold uppercase border-0">University</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Title</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Goal</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Status</th>
                                        <th class="pe-4 py-3 text-end border-0">Created</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if (empty($requests)): ?>
                                        <tr><td colspan="6" class="text-center py-5 text-muted italic">No fund requests found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($requests as $r): ?>
                                            <tr>
                                                <td class="ps-4 py-4 small fw-bold"><?php echo e($r['student_name']); ?></td>
                                                <td class="py-4 small text-body-secondary"><?php echo e($r['university']); ?></td>
                                                <td class="py-4 small line-clamp-1"><?php echo e($r['title']); ?></td>
                                                <td class="py-4 small fw-bold"><?php echo formatNaira($r['amount_needed']); ?></td>
                                                <td class="py-4">
                                                    <?php
                                                        $badge_class = match ($r['status']) {
                                                            'approved' => 'bg-success-subtle text-success',
                                                            'pending' => 'bg-warning-subtle text-warning',
                                                            'rejected' => 'bg-danger-subtle text-danger',
                                                            default => 'bg-secondary-subtle text-secondary'
                                                        };
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?> rounded-pill" style="font-size: 0.65rem;">
                                                        <?php echo ucfirst(str_replace('_', ' ', $r['status'])); ?>
                                                    </span>
                                                </td>
                                                <td class="pe-4 py-4 text-end small"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
