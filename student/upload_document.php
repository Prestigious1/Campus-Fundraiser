<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$student_id = getStudentIdFromUserId($user_id);
if (!$student_id) {
    header('Location: /fundraiser/student/profile.php');
    exit();
}

$pdo = getDBConnection();
$error = '';
$success = '';

// Fetch student's eligible fund requests (pending/under review only)
$stmt = $pdo->prepare("SELECT * FROM fund_requests WHERE student_id = ? AND status IN ('pending', 'under_review') ORDER BY created_at DESC");
$stmt->execute([$student_id]);
$fund_requests = $stmt->fetchAll();

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    $fund_request_id = filter_input(INPUT_POST, 'fund_request_id', FILTER_VALIDATE_INT);
    $file_type = $_POST['file_type'] ?? '';

    $stmt = $pdo->prepare("SELECT id FROM fund_requests WHERE id = ? AND student_id = ?");
    $stmt->execute([$fund_request_id, $student_id]);
    if (!$stmt->fetch()) {
        $error = 'Invalid fund request selected.';
    } elseif (!in_array($file_type, ['school_id', 'admission_letter', 'fee_invoice'])) {
        $error = 'Invalid document type selected.';
    } else {
        $files = $_FILES['document'];
        $file_count = is_array($files['name']) ? count($files['name']) : (empty($files['name']) ? 0 : 1);
        
        if ($file_count == 0 || (is_array($files['name']) && empty($files['name'][0]))) {
            $error = 'Please select at least one file.';
        } else {
            $upload_base = __DIR__ . '/../uploads/documents/';
            if (!is_dir($upload_base)) mkdir($upload_base, 0755, true);
            
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
            $max_size = 5 * 1024 * 1024;
            $success_count = 0;
            $errors = [];

            for ($i = 0; $i < $file_count; $i++) {
                $file_name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
                $file_tmp  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
                $file_size = is_array($files['size']) ? $files['size'][$i] : $files['size'];
                $file_err  = is_array($files['error']) ? $files['error'][$i] : $files['error'];

                if ($file_err !== UPLOAD_ERR_OK) {
                    $errors[] = "$file_name failed to upload (code: $file_err).";
                    continue;
                }

                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                if (!in_array($file_ext, $allowed_extensions)) {
                    $errors[] = "$file_name has an invalid extension.";
                    continue;
                }

                if ($file_size > $max_size) {
                    $errors[] = "$file_name exceeds 5MB limit.";
                    continue;
                }

                $unique_filename = uniqid('doc_', true) . '.' . $file_ext;
                $target_path = $upload_base . $unique_filename;

                if (move_uploaded_file($file_tmp, $target_path)) {
                    $relative_path = 'uploads/documents/' . $unique_filename;
                    $stmt = $pdo->prepare("INSERT INTO documents (fund_request_id, student_id, original_filename, file_path, file_type) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$fund_request_id, $student_id, $file_name, $relative_path, $file_type]);
                    $success_count++;
                } else {
                    $errors[] = "Failed to save $file_name.";
                }
            }

            if ($success_count > 0) {
                $success = "$success_count document(s) uploaded successfully!";
            }
            if (!empty($errors)) {
                $error = implode('<br>', $errors);
            }
        }
    }
}

$page_title = 'Upload Documents';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-6">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <a href="/fundraiser/student/dashboard.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                        <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Dashboard
                    </a>
                </div>

                <div class="text-center mb-5">
                    <h1 class="fw-bold tracking-tight">Upload Verification Files</h1>
                    <p class="text-body-secondary">Attach supporting documents to your pending requests for approval.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                        <i data-lucide="alert-circle" style="width: 16px;"></i>
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success rounded-4 border-0 bg-success-subtle text-success p-4 d-flex align-items-center gap-3 mb-4 shadow-sm">
                        <i data-lucide="check-circle" style="width: 32px; height: 32px;"></i>
                        <div>
                            <h5 class="fw-bold mb-1">Success!</h5>
                            <p class="mb-0 small"><?php echo $success; ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden mb-4">
                    <div class="card-body p-4 p-md-5">
                        <?php if (empty($fund_requests)): ?>
                            <div class="text-center py-4">
                                <div class="bg-body-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                                    <i data-lucide="alert-triangle" class="text-muted" style="width: 32px;"></i>
                                </div>
                                <p class="text-body-secondary mb-4">You have no eligible pending requests for document upload.</p>
                                <a href="/fundraiser/student/request.php" class="btn btn-primary rounded-3">Submit a New Request</a>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" enctype="multipart/form-data" class="row g-4">
                                <div class="col-12">
                                    <label for="fund_request_id" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Select Fund Request</label>
                                    <select id="fund_request_id" name="fund_request_id" class="form-select rounded-3 py-2" required>
                                        <option value="">Choose a request...</option>
                                        <?php foreach ($fund_requests as $req): ?>
                                            <option value="<?php echo $req['id']; ?>">
                                                <?php echo e($req['title']); ?> (<?php echo ucfirst($req['status']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-12">
                                    <label for="file_type" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Document Type</label>
                                    <select id="file_type" name="file_type" class="form-select rounded-3 py-2" required>
                                        <option value="">Choose type...</option>
                                        <option value="school_id">School ID Card</option>
                                        <option value="admission_letter">Admission Letter</option>
                                        <option value="fee_invoice">Fee Invoice / Statement</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="document" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Choose File</label>
                                    <div class="p-4 border border-dashed border-secondary-subtle rounded-3 bg-body-tertiary text-center">
                                        <i data-lucide="upload-cloud" class="text-primary mb-2 mx-auto" style="width: 32px;"></i>
                                        <input type="file" id="document" name="document[]" class="form-control" required accept=".pdf,.jpg,.jpeg,.png" multiple>
                                        <p class="text-body-secondary small mt-2 mb-0">PDF, JPG, or PNG (Max 5MB each, multiple allowed)</p>
                                    </div>
                                </div>

                                <div class="col-12 pt-3">
                                    <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fw-bold">
                                        Upload Document
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Info Card -->
                <div class="card border-0 shadow-sm rounded-4 bg-primary bg-opacity-10">
                    <div class="card-body p-4 d-flex gap-3">
                        <i data-lucide="shield-check" class="text-primary" style="width: 24px; min-width: 24px;"></i>
                        <div>
                            <h6 class="fw-bold mb-1 text-primary">Trust & Safety</h6>
                            <p class="text-body-secondary small mb-0">Your documents are encrypted and only accessible by authorized compliance administrators for verification purposes.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
