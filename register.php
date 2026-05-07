<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);

    if (empty($email) || empty($password) || empty($full_name)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    }

    if (empty($error)) {
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            $result = registerUser($email, $password, $full_name, $phone);
            if ($result['success']) {
                $success = 'Registration successful! You can now <a href="/fundraiser/login.php" class="alert-link">login to your account</a>.';
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Create Student Profile'; require_once __DIR__ . '/includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once 'includes/nav.php'; ?>
    
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-9 col-lg-7 col-xl-6">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-5">
                            <div class="bg-primary-subtle rounded-4 d-inline-flex align-items-center justify-content-center text-primary mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="user-plus" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight">Student Registration</h2>
                            <p class="text-body-secondary small">Join our community of supported and verified students.</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                                <i data-lucide="alert-circle" style="width: 16px;"></i>
                                <?php echo e($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success rounded-3 border-0 bg-success-subtle text-success d-flex align-items-center gap-3 p-4 mb-0">
                                <i data-lucide="check-circle" style="width: 24px; height: 24px;"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Account Created!</h6>
                                    <div class="small"><?php echo $success; ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" class="row g-4">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" id="full_name" name="full_name" class="form-control rounded-3" placeholder="Full Name" required autocomplete="name">
                                        <label for="full_name">Full Name</label>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="form-floating">
                                        <input type="email" id="email" name="email" class="form-control rounded-3" required autocomplete="email" placeholder="name@st.school.edu.ng">
                                        <label for="email">Institutional Email</label>
                                    </div>
                                    <div class="form-text text-primary small fw-semibold mt-2">
                                        <i data-lucide="info" class="me-1" style="width: 12px;"></i> Use your institutional email (.edu, .edu.ng, .ac.uk, etc.)
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-floating">
                                        <input type="text" id="phone" name="phone" class="form-control rounded-3" placeholder="Phone" autocomplete="tel">
                                        <label for="phone">Phone (Optional)</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" id="password" name="password" class="form-control rounded-3" placeholder="Password" required minlength="8" autocomplete="new-password">
                                        <label for="password">Create Password</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control rounded-3" placeholder="Confirm Password" required autocomplete="new-password">
                                        <label for="confirm_password">Confirm Password</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fs-5">
                                        Create my Student Profile
                                    </button>
                                </div>
                            </form>

                            <div class="text-center mt-5 pt-3 border-top">
                                <span class="text-body-secondary small">Already have an account?</span>
                                <a href="/fundraiser/login.php" class="small text-decoration-none fw-bold ms-1">Login here</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
