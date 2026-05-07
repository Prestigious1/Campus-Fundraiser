<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireAdminLogin();

$user_id = $_SESSION['admin_id']; // For admin, user_id is admin_id? Wait, admin is stored in users table with role='admin'. Or is it $_SESSION['admin_id'] = $user['id']? Yes, let's use it as sender_id. Actually, auth.php might set $_SESSION['admin_id']. I'll verify.
// In auth.php, loginAdmin() sets $_SESSION['admin_id'] = $admin['id']. Let's use $user_id = $_SESSION['admin_id'];

$message_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$message_id) {
    header('Location: messages.php');
    exit();
}

$pdo = getDBConnection();
$error = '';
$success = '';

// Get message thread
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as student_name, u.email as student_email 
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.id = ?
");
$stmt->execute([$message_id]);
$message = $stmt->fetch();

if (!$message) {
    die('Message thread not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reply_body'])) {
        $body = filter_input(INPUT_POST, 'reply_body', FILTER_SANITIZE_SPECIAL_CHARS);

        if (empty($body)) {
            $error = 'Please enter a reply.';
        } elseif ($message['status'] === 'closed') {
            $error = 'This thread is closed.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO message_replies (message_id, sender_id, sender_type, body) VALUES (?, ?, 'admin', ?)");
            if ($stmt->execute([$message_id, $_SESSION['admin_id'], $body])) {
                $success = 'Reply sent.';
            } else {
                $error = 'Failed to send reply.';
            }
        }
    } elseif (isset($_POST['close_thread'])) {
        $stmt = $pdo->prepare("UPDATE messages SET status = 'closed' WHERE id = ?");
        $stmt->execute([$message_id]);
        $message['status'] = 'closed';
        $success = 'Thread closed.';
    }
}

$stmt = $pdo->prepare("
    SELECT r.*, 
           COALESCE(u.full_name, a.full_name) as full_name, 
           COALESCE(u.profile_image, NULL) as profile_image 
    FROM message_replies r 
    LEFT JOIN users u ON r.sender_id = u.id AND r.sender_type = 'user'
    LEFT JOIN admins a ON r.sender_id = a.id AND r.sender_type = 'admin'
    WHERE r.message_id = ? 
    ORDER BY r.created_at ASC
");
$stmt->execute([$message_id]);
$replies = $stmt->fetchAll();

$page_title = 'Message Thread - Admin';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5 max-w-3xl mx-auto">
        <div class="mb-4">
            <a href="messages.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Messages
            </a>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1"><?php echo e($message['subject']); ?></h2>
                <div class="text-muted small">Student: <?php echo e($message['student_name']); ?> (<?php echo e($message['student_email']); ?>)</div>
            </div>
            <?php if ($message['status'] === 'open'): ?>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Open</span>
            <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">Closed</span>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i data-lucide="alert-circle" class="me-2" style="width: 16px;"></i><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i data-lucide="check-circle" class="me-2" style="width: 16px;"></i><?php echo e($success); ?></div>
        <?php endif; ?>

        <div class="vstack gap-4 mb-5">
            <!-- Original Message -->
            <div class="card shadow-sm border-0 rounded-4 border-start border-4 border-warning">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between mb-3">
                        <div class="fw-bold text-warning-emphasis"><?php echo e($message['student_name']); ?></div>
                        <div class="small text-muted"><?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?></div>
                    </div>
                    <p class="mb-0 text-body" style="white-space: pre-wrap;"><?php echo e($message['body']); ?></p>
                </div>
            </div>

            <!-- Replies -->
            <?php foreach ($replies as $reply): ?>
                <div class="card shadow-sm border-0 rounded-4 <?php echo $reply['sender_type'] === 'admin' ? 'border-start border-4 border-primary' : 'border-start border-4 border-warning'; ?>">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <?php if (!empty($reply['profile_image'])): ?>
                                    <img src="<?php echo e($reply['profile_image']); ?>" class="rounded-circle" style="width: 24px; height: 24px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.65rem;">
                                        <?php echo substr(e($reply['full_name']), 0, 1); ?>
                                    </div>
                                <?php endif; ?>
                                <span class="fw-bold <?php echo $reply['sender_type'] === 'admin' ? 'text-primary' : 'text-warning-emphasis'; ?>">
                                    <?php echo e($reply['full_name']); ?> <?php echo $reply['sender_type'] === 'admin' ? '<span class="badge bg-primary ms-1" style="font-size: 0.6rem;">Admin</span>' : ''; ?>
                                </span>
                            </div>
                            <div class="small text-muted"><?php echo date('M d, Y H:i', strtotime($reply['created_at'])); ?></div>
                        </div>
                        <p class="mb-0 text-body" style="white-space: pre-wrap;"><?php echo e($reply['body']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Reply Box -->
        <?php if ($message['status'] === 'open'): ?>
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Write a reply to student</label>
                            <textarea name="reply_body" class="form-control rounded-3" rows="4" required placeholder="Type your response here..."></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <button type="submit" name="close_thread" class="btn btn-outline-danger rounded-3 fw-bold" formnovalidate>Close Thread</button>
                            <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold">Send Reply</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center p-4 bg-secondary-subtle rounded-4 text-secondary">
                <i data-lucide="lock" class="mb-2" style="width: 24px;"></i>
                <p class="mb-0 fw-semibold">This conversation is closed.</p>
            </div>
        <?php endif; ?>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
