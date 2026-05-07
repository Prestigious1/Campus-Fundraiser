<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdminLogin();

$pdo = getDBConnection();

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$student_id) {
    die('Invalid student ID.');
}

$stmt = $pdo->prepare("
    SELECT s.*, u.id as user_id, u.email, u.full_name, u.phone, u.is_active, u.created_at as user_created_at
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
if (!$student) {
    die('Student not found.');
}

$stmt = $pdo->prepare("
    SELECT fr.*
    FROM fund_requests fr
    WHERE fr.student_id = ?
    ORDER BY fr.created_at DESC
");
$stmt->execute([$student_id]);
$requests = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT d.*, fr.title as request_title
    FROM documents d
    JOIN fund_requests fr ON d.fund_request_id = fr.id
    WHERE d.student_id = ?
    ORDER BY d.uploaded_at DESC
");
$stmt->execute([$student_id]);
$documents = $stmt->fetchAll();

$page_title = 'Student Profile';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body>
<?php require_once '../includes/nav.php'; ?>
<main class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Student profile</h1>
            <div class="text-body-secondary"><?php echo e($student['full_name']); ?> • <?php echo e($student['email']); ?></div>
        </div>
        <a class="btn btn-outline-secondary" href="/fundraiser/admin/dashboard.php">Back to admin dashboard</a>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-2">Account</div>
                    <div class="row g-2 small">
                        <div class="col-6 text-body-secondary">User ID</div>
                        <div class="col-6 text-end fw-semibold"><?php echo (int)$student['user_id']; ?></div>
                        <div class="col-6 text-body-secondary">Student ID</div>
                        <div class="col-6 text-end fw-semibold"><?php echo (int)$student['id']; ?></div>
                        <div class="col-6 text-body-secondary">Active</div>
                        <div class="col-6 text-end fw-semibold"><?php echo $student['is_active'] ? 'Yes' : 'No'; ?></div>
                        <div class="col-6 text-body-secondary">Joined</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['user_created_at']); ?></div>
                        <div class="col-6 text-body-secondary">Phone</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['phone'] ?? 'N/A'); ?></div>
                    </div>
                    <hr>
                    <div class="fw-semibold mb-2">Student record</div>
                    <div class="row g-2 small">
                        <div class="col-6 text-body-secondary">Matric</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['matric_number']); ?></div>
                        <div class="col-6 text-body-secondary">University</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['university']); ?></div>
                        <div class="col-6 text-body-secondary">Department</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['department'] ?? 'N/A'); ?></div>
                        <div class="col-6 text-body-secondary">Faculty</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['faculty'] ?? 'N/A'); ?></div>
                        <div class="col-6 text-body-secondary">Level</div>
                        <div class="col-6 text-end fw-semibold"><?php echo e($student['level']); ?> Level</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-2">Fund requests</div>
                    <?php if (empty($requests)): ?>
                        <div class="text-body-secondary">No requests yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Status</th>
                                        <th>Needed</th>
                                        <th>Raised</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $r): ?>
                                        <tr>
                                            <td><?php echo (int)$r['id']; ?></td>
                                            <td><?php echo e($r['title']); ?></td>
                                            <td><span class="badge text-bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $r['status'])); ?></span></td>
                                            <td>$<?php echo number_format($r['amount_needed'], 2); ?></td>
                                            <td>$<?php echo number_format($r['amount_raised'], 2); ?></td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-primary" href="/fundraiser/admin/verify.php?id=<?php echo (int)$r['id']; ?>">Verify</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-2">Uploaded documents</div>
                    <?php if (empty($documents)): ?>
                        <div class="text-body-secondary">No documents uploaded.</div>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($documents as $doc): ?>
                                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                   href="/fundraiser/<?php echo e($doc['file_path']); ?>" target="_blank">
                                    <span>
                                        <span class="fw-semibold"><?php echo e($doc['request_title']); ?></span>
                                        <span class="text-body-secondary"> • <?php echo ucwords(str_replace('_', ' ', $doc['file_type'])); ?></span>
                                    </span>
                                    <span class="small text-body-secondary"><?php echo e($doc['original_filename']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once '../includes/footer.php'; ?>
</body>
</html>
