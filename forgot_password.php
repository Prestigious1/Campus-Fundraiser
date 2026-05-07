<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0");
            $stmt->execute([$email]);
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expires_at]);
            $reset_link = "http://localhost/fundraiser/reset_password.php?token=" . $token . "&email=" . urlencode($email);
            
            // Send email using PHPMailer
            require 'vendor/autoload.php';
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'sandbox.smtp.mailtrap.io';
                $mail->SMTPAuth = true;
                $mail->Port = 2525;
                $mail->Username = 'YOUR_MAILTRAP_USERNAME'; // UPDATE THIS
                $mail->Password = 'YOUR_MAILTRAP_PASSWORD'; // UPDATE THIS
                
                $mail->setFrom('support@campusfund.com', 'CampusFund');
                $mail->addAddress($email);
                
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request - CampusFund';
                $mail->Body = "
                    <h2>Password Reset Request</h2>
                    <p>We received a request to reset your password. Click the link below to set a new password:</p>
                    <p><a href='{$reset_link}'>{$reset_link}</a></p>
                    <p>If you didn't request this, you can safely ignore this email.</p>
                ";
                
                $mail->send();
            } catch (Exception $e) {
                // Log email error in production
                error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
            }
        }
        $success = 'If your email is registered, you will receive a password reset link shortly.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $page_title = 'Reset Your Password'; require_once __DIR__ . '/includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once 'includes/nav.php'; ?>
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-8 col-lg-5 col-xl-4">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-4">
                            <div class="bg-warning bg-opacity-10 rounded-4 d-inline-flex align-items-center justify-content-center text-warning mb-3" style="width: 60px; height: 60px;">
                                <i data-lucide="key-round" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h2 class="fw-bold tracking-tight">Forgot Password?</h2>
                            <p class="text-body-secondary small">Enter your email and we'll send you a link to reset your password.</p>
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
                                    <input type="email" class="form-control rounded-3" id="email" name="email" placeholder="name@example.com" required autocomplete="email">
                                    <label for="email">Email address</label>
                                </div>
                                <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fw-bold">
                                    Send Reset Link
                                </button>
                            </form>
                        <?php endif; ?>

                        <div class="text-center mt-4">
                            <a href="/fundraiser/login.php" class="text-decoration-none text-body small fw-bold d-inline-flex align-items-center gap-2">
                                <i data-lucide="arrow-left" style="width: 14px;"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
