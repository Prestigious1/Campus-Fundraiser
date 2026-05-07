<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireAdminLogin();

$pdo = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_thread'])) {
    $thread_id = filter_input(INPUT_POST, 'thread_id', FILTER_VALIDATE_INT);
    if ($thread_id) {
        $stmt = $pdo->prepare("UPDATE messages SET status = 'closed' WHERE id = ?");
        $stmt->execute([$thread_id]);
        $success = 'Thread closed.';
    }
}

$stmt = $pdo->query("
    SELECT m.*, u.full_name as student_name, u.email 
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    ORDER BY m.status DESC, m.created_at DESC
");
$messages = $stmt->fetchAll();

$page_title = 'Support Messages';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold tracking-tight m-0">Support Messages</h1>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i data-lucide="check-circle" class="me-2" style="width: 16px;"></i><?php echo e($success); ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <?php if (empty($messages)): ?>
                    <div class="text-center py-5">
                        <i data-lucide="message-square" class="text-muted mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-body-secondary mb-0">No messages from students.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4 py-3">Student</th>
                                    <th class="py-3">Subject</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3">Date</th>
                                    <th class="pe-4 py-3 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $msg): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold"><?php echo e($msg['student_name']); ?></div>
                                            <div class="small text-muted"><?php echo e($msg['email']); ?></div>
                                        </td>
                                        <td class="py-3 fw-semibold">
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
                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td class="pe-4 py-3 text-end">
                                            <a href="message_view.php?id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-primary rounded-2 shadow-sm">Respond</a>
                                            <?php if ($msg['status'] === 'open'): ?>
                                                <form method="POST" class="d-inline ms-1">
                                                    <input type="hidden" name="thread_id" value="<?php echo $msg['id']; ?>">
                                                    <button type="submit" name="close_thread" class="btn btn-sm btn-outline-secondary rounded-2">Close</button>
                                                </form>
                                            <?php endif; ?>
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

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
