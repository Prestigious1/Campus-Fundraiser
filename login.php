<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$error = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /fundraiser/student/dashboard.php');
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            header('Location: /fundraiser/student/dashboard.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Login'; require_once __DIR__ . '/includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once 'includes/nav.php'; ?>
    
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-8 col-lg-5 col-xl-4">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-4">
                            <div class="bg-primary-subtle rounded-4 d-inline-flex align-items-center justify-content-center text-primary mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="lock" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight">Welcome back</h2>
                            <p class="text-body-secondary small">Securely access your student dashboard</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                                <i data-lucide="alert-circle" style="width: 16px;"></i>
                                <?php echo e($error); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" class="vstack gap-4">
                            <div class="form-floating">
                                <input type="email" class="form-control rounded-3" id="email" name="email" placeholder="name@example.com" required autocomplete="email">
                                <label for="email">Email address</label>
                            </div>
                            <div class="form-floating">
                                <input type="password" class="form-control rounded-3" id="password" name="password" placeholder="Password" required autocomplete="current-password">
                                <label for="password">Password</label>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" value="" id="rememberMe">
                                    <label class="form-check-label text-body-secondary" for="rememberMe">
                                        Remember me
                                    </label>
                                </div>
                                <a href="/fundraiser/forgot_password.php" class="small text-decoration-none fw-bold">Forgot password?</a>
                            </div>

                            <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg">
                                Login to Account
                            </button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top">
                            <span class="text-body-secondary small">Don't have an account?</span>
                            <a href="/fundraiser/register.php" class="small text-decoration-none fw-bold ms-1">Create profile</a>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="/fundraiser/donor/" class="text-decoration-none text-body-secondary small d-inline-flex align-items-center gap-2">
                        <i data-lucide="arrow-left" style="width: 14px;"></i> Browse campaigns as a donor
                    </a>
                </div>
            </div>
        </div>
    </main>

    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
