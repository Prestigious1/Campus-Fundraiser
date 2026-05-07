<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$pdo = getDBConnection();

// Get student ID
$student_id = getStudentIdFromUserId($user_id);
if (!$student_id) {
    header('Location: /fundraiser/student/profile.php');
    exit();
}

// Fetch student info
$stmt = $pdo->prepare("SELECT s.*, u.profile_image FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

// Fetch fund requests for this student
$stmt = $pdo->prepare("SELECT * FROM fund_requests WHERE student_id = ? ORDER BY created_at DESC");
$stmt->execute([$student_id]);
$requests = $stmt->fetchAll();

// Calculate Stats
$total_requests = count($requests);
$approved_requests = 0;
$pending_requests = 0;
$total_raised = 0;

foreach ($requests as $req) {
    if ($req['status'] === 'approved') $approved_requests++;
    if ($req['status'] === 'pending') $pending_requests++;
    $total_raised += $req['amount_raised'];
}

$page_title = 'Student Dashboard';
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
                <h1 class="fw-bold tracking-tight mb-1">Student Dashboard</h1>
                <p class="text-body-secondary mb-0">Welcome back, <span class="fw-bold text-primary"><?php echo e($_SESSION['user_name']); ?></span></p>
            </div>
            <div class="d-flex gap-2">
                <a href="/fundraiser/student/upload_document.php" class="btn btn-outline-secondary rounded-3 d-flex align-items-center gap-2">
                    <i data-lucide="upload-cloud" style="width: 18px;"></i>
                    <span class="d-none d-sm-inline">Upload Documents</span>
                </a>
                <a href="/fundraiser/student/request.php" class="btn btn-primary-gradient rounded-3 shadow-sm d-flex align-items-center gap-2">
                    <i data-lucide="plus-circle" style="width: 18px;"></i>
                    New Request
                </a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="row g-4 mb-5">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="bg-primary-subtle text-primary rounded-3 p-2">
                                <i data-lucide="file-text" style="width: 24px;"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-1"><?php echo $total_requests; ?></h3>
                        <p class="text-body-secondary small mb-0 fw-semibold text-uppercase tracking-wider">Total Requests</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-success border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="bg-success-subtle text-success rounded-3 p-2">
                                <i data-lucide="check-circle" style="width: 24px;"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-1"><?php echo $approved_requests; ?></h3>
                        <p class="text-body-secondary small mb-0 fw-semibold text-uppercase tracking-wider">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="bg-warning-subtle text-warning rounded-3 p-2">
                                <i data-lucide="clock" style="width: 24px;"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-1"><?php echo $pending_requests; ?></h3>
                        <p class="text-body-secondary small mb-0 fw-semibold text-uppercase tracking-wider">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-primary text-white">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="bg-white bg-opacity-25 rounded-3 p-2">
                                <i data-lucide="banknote" style="width: 24px;"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-1"><?php echo formatNaira($total_raised); ?></h3>
                        <p class="text-white-50 small mb-0 fw-semibold text-uppercase tracking-wider">Total Raised</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Requests List -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
            <div class="card-header bg-white py-4 px-4 border-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold mb-0">Your Fund Requests</h4>
            </div>
            <div class="card-body p-0">
                <?php if (empty($requests)): ?>
                    <div class="text-center py-5">
                        <div class="bg-body-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                            <i data-lucide="folder-open" class="text-muted" style="width: 32px;"></i>
                        </div>
                        <p class="text-body-secondary mb-4">You haven't submitted any fund requests yet.</p>
                        <a href="/fundraiser/student/request.php" class="btn btn-primary rounded-3">Submit Your First Request</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-body-tertiary">
                                <tr>
                                    <th class="ps-4 py-3 border-0 small fw-bold text-uppercase tracking-wider text-body-secondary">Title</th>
                                    <th class="py-3 border-0 small fw-bold text-uppercase tracking-wider text-body-secondary">Goal</th>
                                    <th class="py-3 border-0 small fw-bold text-uppercase tracking-wider text-body-secondary">Raised</th>
                                    <th class="py-3 border-0 small fw-bold text-uppercase tracking-wider text-body-secondary">Deadline</th>
                                    <th class="py-3 border-0 small fw-bold text-uppercase tracking-wider text-body-secondary">Status</th>
                                    <th class="pe-4 py-3 border-0 text-end"></th>
                                </tr>
                            </thead>
                            <tbody class="border-top-0">
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td class="ps-4 py-4 fw-bold"><?php echo e($req['title']); ?></td>
                                        <td class="py-4"><?php echo formatNaira($req['amount_needed']); ?></td>
                                        <td class="py-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="fw-bold text-primary"><?php echo formatNaira($req['amount_raised']); ?></span>
                                                <div class="progress flex-grow-1" style="height: 6px; min-width: 80px;">
                                                    <?php $perc = min(100, round(($req['amount_raised']/$req['amount_needed'])*100)); ?>
                                                    <div class="progress-bar" style="width: <?php echo $perc; ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 text-body-secondary"><?php echo date('M d, Y', strtotime($req['deadline'])); ?></td>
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
                                            <span class="badge <?php echo $status_class; ?> rounded-pill">
                                                <?php echo ucfirst(str_replace('_', ' ', $req['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="pe-4 py-4 text-end">
                                            <a href="/fundraiser/student/request_details.php?id=<?php echo $req['id']; ?>" class="btn btn-sm btn-light rounded-2 border">View Details</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Secondary Section: Profile Overview -->
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($student['profile_image'])): ?>
                                <img src="<?php echo e($student['profile_image']); ?>" class="rounded-circle border border-2 border-white shadow-sm" style="width: 48px; height: 48px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px;">
                                    <?php echo substr(e($_SESSION['user_name']), 0, 1); ?>
                                </div>
                            <?php endif; ?>
                            <h5 class="fw-bold mb-0">Profile Overview</h5>
                        </div>
                        <a href="/fundraiser/student/profile.php" class="btn btn-link text-decoration-none small fw-bold">Edit Profile</a>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded-3">
                                <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Matric Number</p>
                                <p class="mb-0 fw-bold"><?php echo e($student['matric_number']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded-3">
                                <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">University</p>
                                <p class="mb-0 fw-bold"><?php echo e($student['university']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded-3">
                                <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Department</p>
                                <p class="mb-0 fw-bold"><?php echo e($student['department'] ?: 'Not Set'); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded-3">
                                <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Level</p>
                                <p class="mb-0 fw-bold"><?php echo e($student['level']); ?> Level</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-center text-center">
                    <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-4" style="width: 80px; height: 80px;">
                        <i data-lucide="help-circle" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Need Help?</h5>
                    <p class="text-body-secondary small mb-4">Check our guide on how to create a successful fund request or contact support.</p>
                    <a href="/fundraiser/student/messages.php" class="btn btn-outline-primary rounded-3 w-100 mb-2">Contact Support</a>
                    <a href="#" class="btn btn-link text-decoration-none small w-100">View Guide</a>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
