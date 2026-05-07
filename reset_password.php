<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($token) || empty($email)) {
    die('Invalid password reset link.');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND email = ? AND used = 0 AND expires_at > NOW()");
$stmt->execute([$token, $email]);
$reset_record = $stmt->fetch();

if (!$reset_record) {
    die('Invalid or expired password reset link.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
        $stmt->execute([$password_hash, $email]);
        $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        $stmt->execute([$token]);
        $success = 'Password updated successfully! You can now <a href="/fundraiser/login.php" class="alert-link">login</a> with your new password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Create New Password'; require_once __DIR__ . '/includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once 'includes/nav.php'; ?>
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-8 col-lg-5 col-xl-4">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-4">
                            <div class="bg-primary-subtle rounded-4 d-inline-flex align-items-center justify-content-center text-primary mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="shield-check" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight">New Password</h2>
                            <p class="text-body-secondary small">Securely update your password for <strong><?php echo e($email); ?></strong></p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger rounded-3 border-0 bg-danger-subtle text-danger small d-flex align-items-center gap-2 mb-4">
                                <i data-lucide="alert-circle" style="width: 16px;"></i>
                                <?php echo e($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success rounded-3 border-0 bg-success-subtle text-success small p-3 mb-4">
                                <i data-lucide="check-circle" class="me-2" style="width: 16px;"></i>
                                <?php echo $success; ?>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" class="vstack gap-4">
                                <div class="form-floating">
                                    <input type="password" class="form-control rounded-3" id="password" name="password" placeholder="New Password" required minlength="8" autocomplete="new-password">
                                    <label for="password">New Password</label>
                                    <div class="form-text small opacity-75">Minimum 8 characters.</div>
                                </div>
                                <div class="form-floating">
                                    <input type="password" class="form-control rounded-3" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required autocomplete="new-password">
                                    <label for="confirm_password">Confirm Password</label>
                                </div>
                                <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fw-bold">
                                    Update Password
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
