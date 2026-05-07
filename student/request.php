<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireLogin();

$pdo = getDBConnection();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get student ID
$student_id = getStudentIdFromUserId($user_id);
if (!$student_id) {
    header('Location: /fundraiser/student/profile.php');
    exit();
}

// Handle fund request submission with document uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS);
    $amount_needed = filter_input(INPUT_POST, 'amount_needed', FILTER_VALIDATE_FLOAT);
    $deadline = $_POST['deadline'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    if (empty($title) || empty($description) || empty($amount_needed) || empty($deadline)) {
        $error = 'Please fill in all required fields.';
    } elseif ($amount_needed <= 0) {
        $error = 'Amount must be greater than 0.';
    } elseif (strtotime($deadline) <= time()) {
        $error = 'Deadline must be a future date.';
    } else {
        // Submit fund request
        $result = submitFundRequest($student_id, $title, $description, $amount_needed, $deadline, $ip_address);
        
        if ($result['success']) {
            $request_id = $result['request_id'];
            $upload_errors = [];
            
            // Handle document uploads (optional during request submission)
            $doc_types = ['school_id' => 'school_id', 'admission_letter' => 'admission_letter', 'fee_invoice' => 'fee_invoice'];
            
            foreach ($doc_types as $file_key => $doc_type) {
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES[$file_key];
                    
                    // Validate file extension
                    $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($file_ext, $allowed_extensions)) {
                        $upload_errors[] = "Invalid extension for " . ucfirst(str_replace('_', ' ', $doc_type));
                        continue;
                    }
                    
                    // Validate file size (max 5MB)
                    $max_size = 5 * 1024 * 1024;
                    if ($file['size'] > $max_size) {
                        $upload_errors[] = ucfirst(str_replace('_', ' ', $doc_type)) . " exceeds 5MB limit.";
                        continue;
                    }
                    
                    // Create upload directory if not exists
                    $upload_base = __DIR__ . '/../uploads/documents/';
                    if (!is_dir($upload_base)) {
                        mkdir($upload_base, 0755, true);
                    }
                    
                    $unique_filename = uniqid('doc_', true) . '.' . $file_ext;
                    $target_path = $upload_base . $unique_filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $target_path)) {
                        $relative_path = 'uploads/documents/' . $unique_filename;
                        $stmt = $pdo->prepare("INSERT INTO documents (fund_request_id, student_id, original_filename, file_path, file_type) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$request_id, $student_id, $file['name'], $relative_path, $doc_type]);
                    } else {
                        $upload_errors[] = "Failed to save " . ucfirst(str_replace('_', ' ', $doc_type));
                    }
                }
            }
            
            if (!empty($upload_errors)) {
                $error = 'Request submitted but some documents failed: ' . implode(', ', $upload_errors);
            } else {
                $success = 'Fund request submitted successfully! Awaiting verification.';
                header('Refresh: 2; URL=/fundraiser/student/dashboard.php');
            }
        } else {
            $error = $result['message'];
        }
    }
}

// Set minimum deadline (tomorrow)
$min_date = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'New Fund Request'; require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <a href="/fundraiser/student/dashboard.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                        <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Dashboard
                    </a>
                </div>

                <div class="text-center mb-5">
                    <h1 class="fw-bold tracking-tight">Create Fund Request</h1>
                    <p class="text-body-secondary">Provide clear details to help donors understand your situation.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                        <i data-lucide="alert-circle" style="width: 16px;"></i>
                        <?php echo $error; ?>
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
                <?php else: ?>
                    <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                        <div class="card-body p-4 p-md-5">
                            <form method="POST" action="" enctype="multipart/form-data" class="row g-4">
                                <div class="col-12">
                                    <label for="title" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Request Title</label>
                                    <input type="text" class="form-control rounded-3 py-3" id="title" name="title" required maxlength="255"
                                           placeholder="e.g., Tuition Assistance for Spring Semester 2024">
                                </div>

                                <div class="col-12">
                                    <label for="description" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Detailed Description</label>
                                    <textarea class="form-control rounded-3 py-3" id="description" name="description" required rows="6"
                                              placeholder="Explain your situation, your academic goals, and why this funding is critical..."></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label for="amount_needed" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Amount Needed ($)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-body-tertiary border-end-0 rounded-start-3">$</span>
                                        <input type="number" class="form-control border-start-0 rounded-end-3 py-3" id="amount_needed" name="amount_needed" required
                                               min="1" step="0.01" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="deadline" class="form-label small fw-bold text-uppercase tracking-wider text-body-secondary">Funding Deadline</label>
                                    <input type="date" class="form-control rounded-3 py-3" id="deadline" name="deadline" required min="<?php echo $min_date; ?>">
                                </div>

                                <!-- Documents Section -->
                                <div class="col-12 mt-5">
                                    <div class="p-4 bg-body-tertiary rounded-4 border border-dashed border-secondary-subtle">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                                            <div>
                                                <h6 class="fw-bold mb-1">Verification Documents</h6>
                                                <p class="text-body-secondary small mb-0">Help us verify your request faster. PDF, JPG, or PNG (Max 5MB).</p>
                                            </div>
                                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 small fw-bold">Optional Now</span>
                                        </div>
                                        
                                        <div class="row g-4">
                                            <div class="col-md-4">
                                                <div class="upload-item">
                                                    <label for="school_id" class="form-label small fw-bold mb-2">School ID Card</label>
                                                    <input type="file" class="form-control form-control-sm" id="school_id" name="school_id" accept=".pdf,.jpg,.jpeg,.png">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="upload-item">
                                                    <label for="admission_letter" class="form-label small fw-bold mb-2">Admission Letter</label>
                                                    <input type="file" class="form-control form-control-sm" id="admission_letter" name="admission_letter" accept=".pdf,.jpg,.jpeg,.png">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="upload-item">
                                                    <label for="fee_invoice" class="form-label small fw-bold mb-2">Fee Invoice / Bill</label>
                                                    <input type="file" class="form-control form-control-sm" id="fee_invoice" name="fee_invoice" accept=".pdf,.jpg,.jpeg,.png">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 mt-5">
                                    <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fs-5">
                                        Submit Request for Verification
                                    </button>
                                    <p class="text-center text-body-secondary small mt-3">
                                        <i data-lucide="shield-check" class="me-1" style="width: 14px;"></i> 
                                        Every request is manually reviewed by our compliance team.
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
