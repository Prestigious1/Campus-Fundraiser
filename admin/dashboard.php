<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdminLogin();

$pdo = getDBConnection();
$admin_id = $_SESSION['admin_id'];

// Handle status filter
$status_filter = $_GET['status'] ?? '';
$allowed_statuses = ['pending', 'under_review', 'approved', 'rejected', 'flagged', ''];
if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

// Build query
$sql = "
    SELECT fr.*, 
           s.id as student_id,
           s.matric_number, s.university, s.level,
           u.full_name, u.email as user_email
    FROM fund_requests fr
    JOIN students s ON fr.student_id = s.id
    JOIN users u ON s.user_id = u.id
";
$params = [];
if ($status_filter !== '') {
    $sql .= " WHERE fr.status = ?";
    $params[] = $status_filter;
}
$sql .= " ORDER BY fr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Stats for dashboard
$stats_stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM fund_requests 
    GROUP BY status
");
$stats = [];
while ($row = $stats_stmt->fetch()) {
    $stats[$row['status']] = $row['count'];
}

$page_title = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>

    <main class="container py-5">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
            <div>
                <h1 class="fw-bold tracking-tight mb-1">Admin Dashboard</h1>
                <p class="text-body-secondary mb-0">Management panel for <span class="fw-bold"><?php echo e($_SESSION['admin_name']); ?></span></p>
            </div>
            <div class="d-flex gap-2">
                <a href="/fundraiser/admin/messages.php" class="btn btn-outline-secondary rounded-3 d-flex align-items-center gap-2 px-4">
                    <i data-lucide="message-square" style="width: 18px;"></i> Support Messages
                </a>
                <a href="/fundraiser/admin/reports.php" class="btn btn-outline-primary rounded-3 d-flex align-items-center gap-2 px-4">
                    <i data-lucide="bar-chart-3" style="width: 18px;"></i> View Reports
                </a>
            </div>
        </div>

        <!-- Stats Bar -->
        <div class="row g-4 mb-5">
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <p class="text-body-secondary small mb-1 fw-bold text-uppercase tracking-wider">Total Requests</p>
                        <h2 class="fw-bold mb-0"><?php echo array_sum($stats); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
                    <div class="card-body p-4">
                        <p class="text-warning small mb-1 fw-bold text-uppercase tracking-wider">Pending</p>
                        <h2 class="fw-bold mb-0 text-warning"><?php echo $stats['pending'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-info border-4">
                    <div class="card-body p-4">
                        <p class="text-info small mb-1 fw-bold text-uppercase tracking-wider">In Review</p>
                        <h2 class="fw-bold mb-0 text-info"><?php echo $stats['under_review'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-success border-4">
                    <div class="card-body p-4">
                        <p class="text-success small mb-1 fw-bold text-uppercase tracking-wider">Approved</p>
                        <h2 class="fw-bold mb-0 text-success"><?php echo $stats['approved'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
                    <div class="card-body p-4">
                        <p class="text-danger small mb-1 fw-bold text-uppercase tracking-wider">Flagged</p>
                        <h2 class="fw-bold mb-0 text-danger"><?php echo $stats['flagged'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-body p-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-md-4 col-lg-3">
                        <label for="status" class="form-label small fw-bold text-body-secondary uppercase">Filter Status</label>
                        <select id="status" name="status" class="form-select rounded-3" onchange="this.form.submit()">
                            <option value="">All Campaigns</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending Verification</option>
                            <option value="under_review" <?php echo $status_filter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="flagged" <?php echo $status_filter === 'flagged' ? 'selected' : ''; ?>>Flagged / Fraud</option>
                        </select>
                    </div>
                    <div class="col-md-8 col-lg-6">
                        <label for="search" class="form-label small fw-bold text-body-secondary uppercase">Quick Search</label>
                        <div class="input-group">
                            <span class="input-group-text bg-body-secondary border-0"><i data-lucide="search" style="width: 16px;"></i></span>
                            <input type="text" class="form-control rounded-end-3 bg-body-secondary border-0" id="search" placeholder="Search by student name or matric...">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data Table -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-body-secondary bg-opacity-50">
                            <tr>
                                <th class="ps-4 py-3 small fw-bold text-uppercase tracking-wider border-0">Student</th>
                                <th class="py-3 small fw-bold text-uppercase tracking-wider border-0">Campaign</th>
                                <th class="py-3 small fw-bold text-uppercase tracking-wider border-0">Goal</th>
                                <th class="py-3 small fw-bold text-uppercase tracking-wider border-0">Raised</th>
                                <th class="py-3 small fw-bold text-uppercase tracking-wider border-0">Status</th>
                                <th class="py-3 small fw-bold text-uppercase tracking-wider border-0">Created</th>
                                <th class="pe-4 py-3 text-end border-0">Action</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="text-body-secondary">No matching requests found.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td class="ps-4 py-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="https://i.pravatar.cc/100?u=<?php echo $req['student_id']; ?>" class="rounded-circle border" style="width: 32px; height: 32px;">
                                                <div>
                                                    <div class="fw-bold small"><?php echo e($req['full_name']); ?></div>
                                                    <div class="text-body-secondary" style="font-size: 0.75rem;"><?php echo e($req['matric_number']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4">
                                            <div class="fw-bold small line-clamp-1" title="<?php echo e($req['title']); ?>"><?php echo e($req['title']); ?></div>
                                        </td>
                                        <td class="py-4 small fw-bold"><?php echo formatNaira($req['amount_needed']); ?></td>
                                        <td class="py-4 small fw-bold text-primary"><?php echo formatNaira($req['amount_raised']); ?></td>
                                        <td class="py-4">
                                            <?php
                                                $status_class = match ($req['status']) {
                                                    'approved' => 'bg-success-subtle text-success',
                                                    'pending' => 'bg-warning-subtle text-warning',
                                                    'rejected' => 'bg-danger-subtle text-danger',
                                                    'under_review' => 'bg-info-subtle text-info',
                                                    'flagged' => 'bg-danger text-white',
                                                    default => 'bg-secondary-subtle text-secondary'
                                                };
                                            ?>
                                            <span class="badge <?php echo $status_class; ?> rounded-pill" style="font-size: 0.7rem;">
                                                <?php echo ucfirst(str_replace('_', ' ', $req['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="py-4 text-body-secondary small"><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                                        <td class="pe-4 py-4 text-end">
                                            <a href="/fundraiser/admin/verify.php?id=<?php echo $req['id']; ?>" class="btn btn-sm btn-primary rounded-2 px-3 fw-bold">Verify</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
