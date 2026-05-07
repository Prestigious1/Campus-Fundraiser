<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if student profile already exists
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT s.*, u.profile_image FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
$stmt->execute([$user_id]);
$existing_profile = $stmt->fetch();

$is_editing = $existing_profile ? true : false;

// Handle profile submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matric_number = filter_input(INPUT_POST, 'matric_number', FILTER_SANITIZE_SPECIAL_CHARS);
    $university = filter_input(INPUT_POST, 'university', FILTER_SANITIZE_SPECIAL_CHARS);
    $department = filter_input(INPUT_POST, 'department', FILTER_SANITIZE_SPECIAL_CHARS);
    $faculty = filter_input(INPUT_POST, 'faculty', FILTER_SANITIZE_SPECIAL_CHARS);
    $level = $_POST['level'] ?? '';
    
    if (empty($matric_number) || empty($university) || empty($level)) {
        $error = 'Please fill in all required fields.';
    } else {
        if ($is_editing) {
            $stmt = $pdo->prepare("UPDATE students SET matric_number = ?, university = ?, department = ?, faculty = ?, level = ? WHERE user_id = ?");
            $stmt->execute([$matric_number, $university, $department, $faculty, $level, $user_id]);
            $success = 'Profile updated successfully!';
        } else {
            $result = saveStudentProfile($user_id, $matric_number, $university, $department, $faculty, $level);
            if ($result['success']) {
                $success = 'Profile created successfully!';
                $is_editing = true;
            } else {
                $error = $result['message'];
            }
        }

        // Handle profile image upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            if (in_array($_FILES['profile_image']['type'], $allowed_types)) {
                $upload_dir = '../uploads/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
                $target_file = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $stmt->execute(['/fundraiser/uploads/profiles/' . $filename, $user_id]);
                    $success .= ' Image uploaded.';
                }
            } else {
                $error = 'Invalid image format. Only JPG, PNG, and GIF are allowed.';
            }
        }
        
        if ($success) {
            header('Refresh: 2; URL=/fundraiser/student/dashboard.php');
        }
    }
}

// Re-fetch profile data if edited
if ($is_editing) {
    $stmt = $pdo->prepare("SELECT s.*, u.profile_image FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
    $stmt->execute([$user_id]);
    $existing_profile = $stmt->fetch();
}

?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Complete Profile'; require_once __DIR__ . '/../includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-10 col-lg-8">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-5">
                            <div class="bg-primary-subtle rounded-4 d-inline-flex align-items-center justify-content-center text-primary mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="user-check" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight"><?php echo $is_editing ? 'Edit Your Profile' : 'Complete Your Profile'; ?></h2>
                            <p class="text-body-secondary small"><?php echo $is_editing ? 'Update your student details and profile picture.' : 'Tell us about your studies to start fundraising.'; ?></p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                                <i data-lucide="alert-circle" style="width: 16px;"></i>
                                <?php echo e($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success rounded-3 border-0 bg-success-subtle text-success d-flex align-items-center gap-3 p-4">
                                <i data-lucide="check-circle" style="width: 24px; height: 24px;"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Profile Saved!</h6>
                                    <div class="small"><?php echo $success; ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" enctype="multipart/form-data" class="row g-4">
                                <div class="col-12 text-center mb-4">
                                    <?php if ($is_editing && !empty($existing_profile['profile_image'])): ?>
                                        <img src="<?php echo e($existing_profile['profile_image']); ?>" class="rounded-circle mb-3 border border-3 border-white shadow" style="width: 100px; height: 100px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div class="form-group text-start">
                                        <label for="profile_image" class="form-label fw-bold small text-body-secondary">Profile Image (Optional)</label>
                                        <input class="form-control rounded-3" type="file" id="profile_image" name="profile_image" accept="image/*">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control rounded-3" id="matric_number" name="matric_number" placeholder="Matric Number" value="<?php echo $is_editing ? e($existing_profile['matric_number']) : ''; ?>" required>
                                        <label for="matric_number">Matric Number</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select rounded-3" id="level" name="level" required>
                                            <option value="">Select Level</option>
                                            <?php $levels = [100, 200, 300, 400, 500]; foreach ($levels as $l): ?>
                                                <option value="<?php echo $l; ?>" <?php echo ($is_editing && $existing_profile['level'] == $l) ? 'selected' : ''; ?>><?php echo $l; ?> Level</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="level">Current Level</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" class="form-control rounded-3" id="university" name="university" placeholder="University" value="<?php echo $is_editing ? e($existing_profile['university']) : ''; ?>" required>
                                        <label for="university">University Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control rounded-3" id="faculty" name="faculty" placeholder="Faculty" value="<?php echo $is_editing ? e($existing_profile['faculty']) : ''; ?>">
                                        <label for="faculty">Faculty (Optional)</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control rounded-3" id="department" name="department" placeholder="Department" value="<?php echo $is_editing ? e($existing_profile['department']) : ''; ?>">
                                        <label for="department">Department (Optional)</label>
                                    </div>
                                </div>
                                
                                <div class="col-12 mt-5">
                                    <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fs-5">
                                        <?php echo $is_editing ? 'Save Changes' : 'Complete Registration'; ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="/fundraiser/student/dashboard.php" class="text-decoration-none text-body-secondary small">
                        Skip for now and go to dashboard
                    </a>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
