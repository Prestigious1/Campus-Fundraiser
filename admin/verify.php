<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdminLogin();

$pdo = getDBConnection();
$admin_id = $_SESSION['admin_id'];
$error = '';
$success = '';

$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$request_id) {
    die('Invalid request ID.');
}

// Fetch fund request with student details
$requestSql = "
    SELECT fr.*, 
           s.matric_number, s.university, s.department, s.faculty, s.level,
           u.full_name, u.email as user_email, u.phone
    FROM fund_requests fr
    JOIN students s ON fr.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE fr.id = ?
";
$stmt = $pdo->prepare($requestSql);
$stmt->execute([$request_id]);
$request = $stmt->fetch();
if (!$request) {
    die('Fund request not found.');
}

// Fetch documents
$stmt = $pdo->prepare("SELECT * FROM documents WHERE fund_request_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$request_id]);
$documents = $stmt->fetchAll();

// Handle verification action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);
    $ip_address = $_SERVER['REMOTE_ADDR'];

    $allowed_actions = ['approve', 'reject', 'flag', 'review'];
    if (!in_array($action, $allowed_actions)) {
        $error = 'Invalid action selected.';
    } else {
        if ($action === 'approve' && empty($documents)) {
            $error = 'Approval requires at least one verification document.';
        } else {
            $status_map = [
                'approve' => 'approved',
                'reject' => 'rejected',
                'flag' => 'flagged',
                'review' => 'under_review'
            ];
            $new_status = $status_map[$action];

            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("UPDATE fund_requests SET status = ?, admin_message = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$new_status, $notes, $request_id]);

                $stmt = $pdo->prepare("INSERT INTO verification_logs (fund_request_id, admin_id, action, notes, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$request_id, $admin_id, $action, $notes, $ip_address]);

                $pdo->commit();
                $success = 'Status updated to ' . ucfirst(str_replace('_', ' ', $new_status)) . ' successfully!';
                notifyRequestStatusChange($request_id, $new_status, $notes);
                
                // Refresh data
                $stmt = $pdo->prepare($requestSql);
                $stmt->execute([$request_id]);
                $request = $stmt->fetch();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch history
$stmt = $pdo->prepare("SELECT vl.*, a.full_name as admin_name FROM verification_logs vl JOIN admins a ON vl.admin_id = a.id WHERE vl.fund_request_id = ? ORDER BY vl.created_at DESC");
$stmt->execute([$request_id]);
$logs = $stmt->fetchAll();

$page_title = 'Verify Request #' . $request_id;
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>

    <main class="container py-5">
        <div class="mb-4">
            <a href="/fundraiser/admin/dashboard.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Dashboard
            </a>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
            <div>
                <h1 class="fw-bold tracking-tight mb-1">Verify Request #<?php echo $request['id']; ?></h1>
                <p class="text-body-secondary mb-0">Review student details and documents for verification.</p>
            </div>
            <?php
                $status_class = match ($request['status']) {
                    'approved' => 'bg-success-subtle text-success',
                    'pending' => 'bg-warning-subtle text-warning',
                    'rejected' => 'bg-danger-subtle text-danger',
                    'under_review' => 'bg-info-subtle text-info',
                    'flagged' => 'bg-danger text-white',
                    default => 'bg-secondary-subtle text-secondary'
                };
            ?>
            <span class="badge <?php echo $status_class; ?> rounded-pill px-4 py-2 fs-6">
                Current Status: <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
            </span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small mb-4 d-flex align-items-center gap-2">
                <i data-lucide="alert-circle" style="width: 18px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success rounded-3 border-0 bg-success-subtle text-success small mb-4 d-flex align-items-center gap-2">
                <i data-lucide="check-circle" style="width: 18px;"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Side: Student & Request Info -->
            <div class="col-lg-7">
                <!-- Request Details -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-4">Campaign Details</h5>
                    <div class="mb-4">
                        <label class="small fw-bold text-body-secondary uppercase tracking-widest mb-1">Title</label>
                        <p class="fw-bold fs-5 mb-0"><?php echo e($request['title']); ?></p>
                    </div>
                    <div class="mb-4">
                        <label class="small fw-bold text-body-secondary uppercase tracking-widest mb-1">Description</label>
                        <div class="p-3 bg-body-tertiary rounded-3 small leading-relaxed">
                            <?php echo nl2br(e($request['description'])); ?>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="small fw-bold text-body-secondary uppercase tracking-widest mb-1">Goal</label>
                            <p class="fw-bold mb-0 text-primary"><?php echo formatNaira($request['amount_needed']); ?></p>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="small fw-bold text-body-secondary uppercase tracking-widest mb-1">Raised</label>
                            <p class="fw-bold mb-0"><?php echo formatNaira($request['amount_raised']); ?></p>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="small fw-bold text-body-secondary uppercase tracking-widest mb-1">Deadline</label>
                            <p class="fw-bold mb-0"><?php echo date('M d, Y', strtotime($request['deadline'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Student Profile -->
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="https://i.pravatar.cc/100?u=<?php echo $request['student_id']; ?>" class="rounded-circle border" style="width: 48px; height: 48px;">
                        <h5 class="fw-bold mb-0">Student Profile</h5>
                    </div>
                    <div class="row g-4 small">
                        <div class="col-md-6">
                            <p class="text-body-secondary mb-1">Full Name</p>
                            <p class="fw-bold mb-0"><?php echo e($request['full_name']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-body-secondary mb-1">Email / Phone</p>
                            <p class="fw-bold mb-0"><?php echo e($request['user_email']); ?> <br> <span class="text-muted"><?php echo e($request['phone'] ?: 'No Phone'); ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-body-secondary mb-1">University / Matric</p>
                            <p class="fw-bold mb-0"><?php echo e($request['university']); ?> <br> <span class="text-muted"><?php echo e($request['matric_number']); ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-body-secondary mb-1">Department / Level</p>
                            <p class="fw-bold mb-0"><?php echo e($request['department'] ?: 'N/A'); ?> <br> <span class="text-muted"><?php echo e($request['level']); ?> Level</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Documents & Actions -->
            <div class="col-lg-5">
                <!-- Documents Gallery -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-4">Uploaded Documents</h5>
                    <?php if (empty($documents)): ?>
                        <div class="p-5 text-center bg-body-tertiary rounded-4">
                            <i data-lucide="file-warning" class="text-muted mb-2" style="width: 32px; height: 32px;"></i>
                            <p class="text-body-secondary small mb-0">No documents provided yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="vstack gap-3">
                            <?php foreach ($documents as $doc): ?>
                                <div class="p-3 border rounded-3 bg-body-tertiary d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3 overflow-hidden">
                                        <div class="bg-white rounded-3 p-2 shadow-xs text-primary">
                                            <i data-lucide="file-text" style="width: 20px;"></i>
                                        </div>
                                        <div class="overflow-hidden">
                                            <p class="small fw-bold mb-0 text-truncate"><?php echo ucwords(str_replace('_', ' ', $doc['file_type'])); ?></p>
                                            <p class="text-muted mb-0" style="font-size: 0.65rem;"><?php echo e($doc['original_filename']); ?></p>
                                        </div>
                                    </div>
                                    <a href="/fundraiser/<?php echo e($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-2 px-3 fw-bold">View</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Verification Action Card -->
                <div class="card border-0 shadow-2xl rounded-4 p-4 overflow-hidden bg-white">
                    <h5 class="fw-bold mb-4">Take Action</h5>
                    <form method="POST" action="" class="vstack gap-4">
                        <div>
                            <label for="action" class="form-label small fw-bold text-body-secondary uppercase">Decision</label>
                            <select id="action" name="action" class="form-select rounded-3 py-2" required>
                                <option value="">Select decision...</option>
                                <option value="review" <?php echo $request['status'] === 'pending' ? 'selected' : ''; ?>>Mark Under Review</option>
                                <option value="approve" class="text-success fw-bold">Approve Campaign</option>
                                <option value="reject" class="text-danger fw-bold">Reject Request</option>
                                <option value="flag" class="text-warning fw-bold">Flag for Fraud</option>
                            </select>
                        </div>
                        <div>
                            <label for="notes" class="form-label small fw-bold text-body-secondary uppercase">Decision Notes</label>
                            <textarea id="notes" name="notes" class="form-control rounded-3" rows="4" placeholder="Enter reason for approval or rejection..."></textarea>
                            <div class="form-text small italic">This message will be visible to the student.</div>
                        </div>
                        <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fw-bold">
                            Update Verification Status
                        </button>
                    </form>
                </div>
            </div>

            <!-- History Section -->
            <div class="col-12 mt-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-4 px-4 border-0">
                        <h5 class="fw-bold mb-0">Verification History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-body-secondary bg-opacity-50">
                                    <tr>
                                        <th class="ps-4 py-3 small fw-bold uppercase border-0">Date</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Admin</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Action</th>
                                        <th class="py-3 small fw-bold uppercase border-0">Notes</th>
                                        <th class="pe-4 py-3 text-end border-0">IP Address</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <?php if (empty($logs)): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted small italic">No actions logged yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td class="ps-4 py-4 small fw-bold"><?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?></td>
                                                <td class="py-4 small"><?php echo e($log['admin_name']); ?></td>
                                                <td class="py-4">
                                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill uppercase" style="font-size: 0.65rem;">
                                                        <?php echo e($log['action']); ?>
                                                    </span>
                                                </td>
                                                <td class="py-4 small text-body-secondary"><?php echo e($log['notes'] ?: 'No notes'); ?></td>
                                                <td class="pe-4 py-4 text-end small font-monospace"><?php echo e($log['ip_address']); ?></td>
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
