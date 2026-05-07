<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$student_id = getStudentIdFromUserId($user_id);
if (!$student_id) {
    header('Location: /fundraiser/student/profile.php');
    exit();
}

$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$request_id) {
    die('Invalid request ID.');
}

// Fetch request
$stmt = $pdo->prepare("SELECT * FROM fund_requests WHERE id = ? AND student_id = ? LIMIT 1");
$stmt->execute([$request_id, $student_id]);
$request = $stmt->fetch();
if (!$request) {
    die('Request not found.');
}

// Fetch documents
$stmt = $pdo->prepare("SELECT * FROM documents WHERE fund_request_id = ? AND student_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$request_id, $student_id]);
$documents = $stmt->fetchAll();

$page_title = 'Request Details';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="mb-4">
            <a href="/fundraiser/student/dashboard.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Dashboard
            </a>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
            <div>
                <h1 class="fw-bold tracking-tight mb-1">Request #<?php echo (int)$request['id']; ?></h1>
                <p class="text-body-secondary mb-0"><?php echo e($request['title']); ?></p>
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
                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
            </span>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-4">Campaign Information</h5>
                    <div class="row g-4 mb-4">
                        <div class="col-6 col-md-4">
                            <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Goal</p>
                            <p class="h4 fw-bold mb-0 text-primary"><?php echo formatNaira($request['amount_needed']); ?></p>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Raised</p>
                            <p class="h4 fw-bold mb-0 text-success"><?php echo formatNaira($request['amount_raised']); ?></p>
                        </div>
                        <div class="col-12 col-md-4">
                            <p class="text-body-secondary small mb-1 uppercase tracking-widest fw-bold">Deadline</p>
                            <p class="h4 fw-bold mb-0"><?php echo date('M d, Y', strtotime($request['deadline'])); ?></p>
                        </div>
                    </div>
                    
                    <?php 
                        $perc = ($request['amount_needed'] > 0) ? min(100, round(($request['amount_raised']/$request['amount_needed'])*100)) : 0;
                    ?>
                    <div class="progress mb-4" style="height: 12px;">
                        <div class="progress-bar bg-primary rounded-pill" style="width: <?php echo $perc; ?>%"></div>
                    </div>

                    <h6 class="fw-bold mb-2">Description</h6>
                    <div class="p-3 bg-body-tertiary rounded-3 small leading-relaxed text-body-secondary">
                        <?php echo nl2br(e($request['description'])); ?>
                    </div>
                </div>

                <?php if (!empty($request['admin_message'])): ?>
                    <div class="card border-0 shadow-sm rounded-4 bg-primary bg-opacity-10 border-start border-primary border-4 p-4">
                        <h6 class="fw-bold mb-2 text-primary d-flex align-items-center gap-2">
                            <i data-lucide="message-square" style="width: 18px;"></i>
                            Compliance Team Feedback
                        </h6>
                        <p class="mb-0 small leading-relaxed"><?php echo nl2br(e($request['admin_message'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-4">Verification Files</h5>
                    <?php if (empty($documents)): ?>
                        <div class="p-5 text-center bg-body-tertiary rounded-4">
                            <i data-lucide="file-warning" class="text-muted mb-2" style="width: 32px; height: 32px;"></i>
                            <p class="text-body-secondary small mb-3">No documents provided for this request.</p>
                            <a href="/fundraiser/student/upload_document.php" class="btn btn-sm btn-primary rounded-2 px-3 fw-bold">Upload Files</a>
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
                            <div class="mt-2">
                                <a href="/fundraiser/student/upload_document.php" class="btn btn-link text-decoration-none small fw-bold p-0">+ Add more documents</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 bg-info bg-opacity-10">
                    <div class="d-flex gap-3">
                        <i data-lucide="info" class="text-info" style="width: 24px; min-width: 24px;"></i>
                        <p class="small mb-0 text-info-emphasis">Requests are typically reviewed within 48-72 business hours. Once approved, your campaign will be visible to all potential donors.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
