<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all_read'])) {
        markAllNotificationsRead($user_id);
        header('Location: /fundraiser/student/notifications.php');
        exit();
    }
    if (isset($_POST['mark_read'])) {
        $nid = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
        if ($nid) {
            markNotificationRead($nid, $user_id);
        }
        header('Location: /fundraiser/student/notifications.php');
        exit();
    }
}

$notifications = getNotificationsForUser($user_id, 200);
$page_title = 'Notifications';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
                    <div>
                        <h1 class="fw-bold tracking-tight mb-1">Notifications</h1>
                        <p class="text-body-secondary mb-0">Stay updated on your request status and contributions.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="/fundraiser/student/dashboard.php" class="btn btn-outline-secondary rounded-3 d-flex align-items-center gap-2 px-3 fw-bold small">
                            <i data-lucide="arrow-left" style="width: 14px;"></i> Dashboard
                        </a>
                        <?php if (!empty($notifications)): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="mark_all_read" value="1">
                                <button type="submit" class="btn btn-primary rounded-3 d-flex align-items-center gap-2 px-3 fw-bold small shadow-sm">
                                    <i data-lucide="check-check" style="width: 14px;"></i> Mark All Read
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="card shadow-sm border-0 rounded-4 p-5 text-center bg-white">
                        <div class="bg-body-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-4 mx-auto" style="width: 80px; height: 80px;">
                            <i data-lucide="bell-off" class="text-muted" style="width: 40px; height: 40px;"></i>
                        </div>
                        <h5 class="fw-bold mb-1">All caught up!</h5>
                        <p class="text-body-secondary small mb-0">You have no new notifications at this time.</p>
                    </div>
                <?php else: ?>
                    <div class="vstack gap-3">
                        <?php foreach ($notifications as $n): ?>
                            <div class="card border-0 shadow-sm rounded-4 overflow-hidden <?php echo $n['is_read'] ? 'bg-white' : 'border-start border-primary border-4 bg-primary bg-opacity-10'; ?>">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div class="d-flex gap-3">
                                            <div class="mt-1">
                                                <?php if($n['type'] === 'request_status'): ?>
                                                    <i data-lucide="info" class="text-primary" style="width: 20px;"></i>
                                                <?php else: ?>
                                                    <i data-lucide="bell" class="text-body-secondary" style="width: 20px;"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold mb-1"><?php echo e($n['title']); ?></h6>
                                                <p class="text-body-secondary small mb-2"><?php echo date('M d, Y H:i', strtotime($n['created_at'])); ?></p>
                                                <p class="mb-0 small leading-relaxed text-body"><?php echo nl2br(e($n['message'])); ?></p>
                                            </div>
                                        </div>
                                        <?php if (!$n['is_read']): ?>
                                            <form method="POST" action="" class="ms-auto">
                                                <input type="hidden" name="notification_id" value="<?php echo (int)$n['id']; ?>">
                                                <button class="btn btn-sm btn-light border rounded-2 px-3 fw-bold" type="submit" name="mark_read" value="1" style="font-size: 0.7rem;">Mark Read</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
