<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$error = '';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    header('Location: /fundraiser/admin/dashboard.php');
    exit();
}

// Handle admin login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $result = loginAdmin($email, $password);
        if ($result['success']) {
            header('Location: /fundraiser/admin/dashboard.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Compliance Portal Access'; require_once __DIR__ . '/../includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-dark bg-opacity-95">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-8 col-lg-5 col-xl-4">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden bg-white">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-5">
                            <div class="bg-danger bg-opacity-10 rounded-4 d-inline-flex align-items-center justify-content-center text-danger mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="shield-alert" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight">Compliance Portal</h2>
                            <p class="text-body-secondary small">Restricted access for verification officers only.</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                                <i data-lucide="alert-octagon" style="width: 16px;"></i>
                                <?php echo e($error); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" class="vstack gap-4">
                            <div class="form-floating">
                                <input type="email" class="form-control rounded-3 border-0 bg-body-tertiary" id="email" name="email" placeholder="admin@campusfund.com" required autocomplete="email">
                                <label for="email">Internal ID / Email</label>
                            </div>
                            <div class="form-floating">
                                <input type="password" class="form-control rounded-3 border-0 bg-body-tertiary" id="password" name="password" placeholder="Password" required autocomplete="current-password">
                                <label for="password">Security Token / Password</label>
                            </div>
                            
                            <button type="submit" class="btn btn-danger w-100 py-3 rounded-3 shadow-lg fw-bold">
                                Secure Login
                            </button>
                        </form>

                        <div class="text-center mt-5">
                            <a href="/fundraiser/" class="text-decoration-none text-body small fw-bold d-inline-flex align-items-center gap-2 opacity-50 hover-opacity-100">
                                <i data-lucide="arrow-left" style="width: 14px;"></i> Return to Public Site
                            </a>
                        </div>
                    </div>
                </div>
                <p class="text-center text-white-50 small mt-4">
                    Authorized access only. All sessions are logged for audit purposes.
                </p>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
