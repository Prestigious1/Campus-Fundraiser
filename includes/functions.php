<?php
/**
 * Reusable helper functions for CFRS
 * Handles student profile, fund requests, and general logic
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Format a monetary value as Nigerian Naira.
 * Usage: echo formatNaira($amount);  → ₦1,500.00
 */
function formatNaira($amount) {
    return '&#x20A6;' . number_format((float)$amount, 2);
}

/**
 * Create a notification (stored in DB)
 */
function createNotification($user_id, $type, $title, $message, $recipient_email = null) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, recipient_email, type, title, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$user_id, $recipient_email, $type, $title, $message]);
    } catch (Exception $e) {
        // If DB isn't migrated yet, don't break core flows
        return false;
    }
}

/**
 * Count unread notifications for a user
 */
function getUnreadNotificationCount($user_id) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([(int)$user_id]);
        $row = $stmt->fetch();
        return $row ? (int)$row['cnt'] : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Fetch notifications for a user (newest first)
 */
function getNotificationsForUser($user_id, $limit = 100) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT " . (int)$limit . "
        ");
        $stmt->execute([(int)$user_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Mark a single notification read (must belong to user)
 */
function markNotificationRead($notification_id, $user_id) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        return $stmt->execute([(int)$notification_id, (int)$user_id]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Mark all notifications read for a user
 */
function markAllNotificationsRead($user_id) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        return $stmt->execute([(int)$user_id]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Create or update student profile
 */
function saveStudentProfile($user_id, $matric_number, $university, $department, $faculty, $level) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id FROM students WHERE matric_number = ? OR user_id = ?");
    $stmt->execute([$matric_number, $user_id]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Matric number already registered or profile exists.'];
    }
    $stmt = $pdo->prepare("INSERT INTO students (user_id, matric_number, university, department, faculty, level) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $matric_number, $university, $department, $faculty, $level]);
    return ['success' => true, 'message' => 'Profile updated successfully.'];
}

/**
 * Submit a new fund request with IP tracking
 */
function submitFundRequest($student_id, $title, $description, $amount_needed, $deadline, $ip_address = null) {
    $pdo = getDBConnection();

    // Integrity: ensure student profile exists and is complete
    $stmt = $pdo->prepare("
        SELECT s.id, s.matric_number, s.university, s.level, u.is_active
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
        LIMIT 1
    ");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) {
        return ['success' => false, 'message' => 'Student profile not found. Please complete your profile before submitting a request.'];
    }
    if (empty($student['matric_number']) || empty($student['university']) || empty($student['level'])) {
        return ['success' => false, 'message' => 'Student profile is incomplete. Please update your profile before submitting a request.'];
    }
    if (isset($student['is_active']) && !$student['is_active']) {
        return ['success' => false, 'message' => 'Account is deactivated. Please contact support.'];
    }

    if (strtotime($deadline) <= time()) {
        return ['success' => false, 'message' => 'Deadline must be a future date.'];
    }
    if ($amount_needed <= 0) {
        return ['success' => false, 'message' => 'Amount must be greater than 0.'];
    }
    $fraud_check = checkSuspiciousActivity($student_id, $ip_address);
    $stmt = $pdo->prepare("INSERT INTO fund_requests (student_id, title, description, amount_needed, deadline, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$student_id, $title, $description, $amount_needed, $deadline, $ip_address]);
    $request_id = $pdo->lastInsertId();
    if ($fraud_check['is_suspicious']) {
        $admin_id = 1; // Default admin for system-generated reports
        $stmt = $pdo->prepare("INSERT INTO fraud_reports (fund_request_id, reported_by, reason) VALUES (?, ?, ?)");
        $stmt->execute([$request_id, $admin_id, $fraud_check['reason']]);
        $stmt = $pdo->prepare("UPDATE fund_requests SET status = 'flagged' WHERE id = ?");
        $stmt->execute([$request_id]);
    }
    return ['success' => true, 'message' => 'Fund request submitted successfully. Awaiting verification.', 'request_id' => $request_id];
}

/**
 * Check for suspicious activity patterns
 */
function checkSuspiciousActivity($student_id, $ip_address) {
    $pdo = getDBConnection();
    $reasons = [];
    if ($ip_address) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM fund_requests WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute([$ip_address]);
        $result = $stmt->fetch();
        if ($result && $result['count'] >= 3) {
            $reasons[] = "Multiple requests from same IP ({$ip_address}) in 24 hours";
        }
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM fund_requests WHERE student_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt->execute([$student_id]);
    $result = $stmt->fetch();
    if ($result && $result['count'] >= 2) {
        $reasons[] = "Multiple requests from same student in 7 days";
    }
    $stmt = $pdo->prepare("SELECT s.matric_number, COUNT(*) as count FROM students s JOIN fund_requests fr ON s.id = fr.student_id WHERE s.id = ? GROUP BY s.matric_number");
    $stmt->execute([$student_id]);
    $result = $stmt->fetch();
    if ($result && $result['count'] > 1) {
        $reasons[] = "Duplicate matric number detected";
    }

    // Check for duplicate email (same user creating multiple student profiles)
    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if ($student) {
        $stmt = $pdo->prepare("
            SELECT u.email, COUNT(*) as count
            FROM users u
            JOIN students s ON u.id = s.user_id
            WHERE u.id = ?
            GROUP BY u.email
        ");
        $stmt->execute([$student['user_id']]);
        $result = $stmt->fetch();
        if ($result && $result['count'] > 1) {
            $reasons[] = "Duplicate student profile for email: " . $result['email'];
        }
    }
    if (!empty($reasons)) {
        return ['is_suspicious' => true, 'reason' => implode('; ', $reasons)];
    }
    return ['is_suspicious' => false, 'reason' => ''];
}

/**
 * Get student ID from user ID
 */
function getStudentIdFromUserId($user_id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row ? $row['id'] : null;
}

/**
 * Log admin action to verification_logs
 */
function logAdminAction($fund_request_id, $admin_id, $action, $notes, $ip_address) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO verification_logs (fund_request_id, admin_id, action, notes, ip_address) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$fund_request_id, $admin_id, $action, $notes, $ip_address]);
}

/**
 * Send donation receipt to donor via email
 */
function sendDonationReceipt($donation_id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT d.*, fr.title as request_title
        FROM donations d
        JOIN fund_requests fr ON d.fund_request_id = fr.id
        WHERE d.id = ?
    ");
    $stmt->execute([$donation_id]);
    $donation = $stmt->fetch();
    if (!$donation) return false;

    $donor_name      = $donation['donor_name'];
    $donor_email     = $donation['donor_email'];
    $amount          = $donation['amount'];
    $request_title   = $donation['request_title'];
    $transaction_ref = $donation['transaction_ref'];

    $receipt_html  = '<html><body>';
    $receipt_html .= '<h1>Thank You for Your Donation!</h1>';
    $receipt_html .= '<p>Dear ' . e($donor_name) . ',</p>';
    $receipt_html .= '<p>Your donation of $' . number_format($amount, 2) . ' to "' . e($request_title) . '" has been received.</p>';
    $receipt_html .= '<p><strong>Transaction Reference:</strong> ' . e($transaction_ref) . '</p>';
    $receipt_html .= '<p><strong>Date:</strong> ' . date('Y-m-d H:i:s') . '</p>';
    $receipt_html .= '<p>Thank you for supporting verified students through CFRS!</p>';
    $receipt_html .= '</body></html>';

    $to      = $donor_email;
    $subject = "Donation Receipt - CFRS";
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: noreply@cfrs.com\r\n";
    @mail($to, $subject, $receipt_html, $headers);
    return true;
}

/**
 * Notify student that they received a donation
 */
function sendStudentNotification($fund_request_id, $amount) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT fr.title, u.email, u.full_name
        FROM fund_requests fr
        JOIN students s ON fr.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE fr.id = ?
    ");
    $stmt->execute([$fund_request_id]);
    $student = $stmt->fetch();
    if (!$student) return false;

    $to      = $student['email'];
    $subject = "You Received a Donation! - CFRS";
    $message  = '<html><body>';
    $message .= '<h1>Congratulations!</h1>';
    $message .= '<p>Dear ' . e($student['full_name']) . ',</p>';
    $message .= '<p>Your fund request "' . e($student['title']) . '" has received a donation of $' . number_format($amount, 2) . '.</p>';
    $message .= '<p>Login to your <a href="http://localhost/fundraiser/student/dashboard.php">dashboard</a> to see updated amount.</p>';
    $message .= '</body></html>';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: noreply@cfrs.com\r\n";
    @mail($to, $subject, $message, $headers);
    return true;
}

/**
 * Notify student about request status change (approve/reject/flag/review)
 */
function notifyRequestStatusChange($fund_request_id, $new_status, $admin_message = '') {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT fr.title, fr.id, u.id as user_id, u.email, u.full_name
        FROM fund_requests fr
        JOIN students s ON fr.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE fr.id = ?
        LIMIT 1
    ");
    $stmt->execute([$fund_request_id]);
    $row = $stmt->fetch();
    if (!$row) return false;

    $status_label = ucfirst(str_replace('_', ' ', $new_status));
    $title = "Request {$status_label} - CFRS";
    $msg   = "Your fund request \"{$row['title']}\" is now {$status_label}.";
    if (trim((string)$admin_message) !== '') {
        $msg .= "\n\nAdmin message:\n" . trim((string)$admin_message);
    }

    createNotification((int)$row['user_id'], 'request_status', $title, $msg, $row['email']);

    $to      = $row['email'];
    $subject = $title;
    $message  = '<html><body>';
    $message .= '<h2>' . e($status_label) . '</h2>';
    $message .= '<p>Dear ' . e($row['full_name']) . ',</p>';
    $message .= '<p>Your fund request "<strong>' . e($row['title']) . '</strong>" is now <strong>' . e($status_label) . '</strong>.</p>';
    if (trim((string)$admin_message) !== '') {
        $message .= '<p><strong>Admin message:</strong><br>' . nl2br(e(trim((string)$admin_message))) . '</p>';
    }
    $message .= '<p>You can view it on your dashboard.</p>';
    $message .= '</body></html>';
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: noreply@cfrs.com\r\n";
    @mail($to, $subject, $message, $headers);

    return true;
}

/**
 * Change user password (requires current password verification)
 */
function changePassword($user_id, $current_password, $new_password) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        return ['success' => false, 'message' => 'User not found.'];
    }
    if (!password_verify($current_password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Current password is incorrect.'];
    }
    if (strlen($new_password) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
    }
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$new_hash, $user_id]);
    return ['success' => true, 'message' => 'Password changed successfully.'];
}

/**
 * Update user profile information
 */
function updateUserProfile($user_id, $full_name, $phone) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
    $stmt->execute([$full_name, $phone, $user_id]);
    $_SESSION['user_name'] = $full_name;
    return ['success' => true, 'message' => 'Profile updated successfully.'];
}

/**
 * Fetch approved fund requests for the home page
 */
function getApprovedRequests($limit = 3) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT fr.*, u.full_name as student_name, u.profile_image, s.university
            FROM fund_requests fr
            JOIN students s ON fr.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE fr.status = 'approved'
            ORDER BY fr.created_at DESC
            LIMIT " . (int)$limit . "
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}
