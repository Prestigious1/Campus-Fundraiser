<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$pdo = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_SPECIAL_CHARS);
    $body = filter_input(INPUT_POST, 'body', FILTER_SANITIZE_SPECIAL_CHARS);

    if (empty($subject) || empty($body)) {
        $error = 'Please enter a subject and message.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, subject, body) VALUES (?, ?, ?)");
        if ($stmt->execute([$user_id, $subject, $body])) {
            $success = 'Message sent to admin successfully.';
        } else {
            $error = 'Failed to send message.';
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM messages WHERE sender_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll();

$page_title = 'My Messages';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold tracking-tight m-0">Contact Admin</h1>
            <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                <i data-lucide="plus" style="width: 16px;"></i> New Message
            </button>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i data-lucide="alert-circle" class="me-2" style="width: 16px;"></i><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i data-lucide="check-circle" class="me-2" style="width: 16px;"></i><?php echo e($success); ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <?php if (empty($messages)): ?>
                    <div class="text-center py-5">
                        <i data-lucide="message-square" class="text-muted mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-body-secondary mb-0">You have no messages yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4 py-3">Subject</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3">Date</th>
                                    <th class="pe-4 py-3 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $msg): ?>
                                    <tr>
                                        <td class="ps-4 py-3 fw-semibold">
                                            <a href="message_view.php?id=<?php echo $msg['id']; ?>" class="text-decoration-none text-body">
                                                <?php echo e($msg['subject']); ?>
                                            </a>
                                        </td>
                                        <td class="py-3">
                                            <?php if ($msg['status'] === 'open'): ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill">Open</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-body-secondary small">
                                            <?php echo date('M d, Y', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td class="pe-4 py-3 text-end">
                                            <a href="message_view.php?id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-light border">View Thread</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Send Message to Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Subject</label>
                        <input type="text" name="subject" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Message</label>
                        <textarea name="body" class="form-control rounded-3" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Send</button>
                </div>
            </form>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
