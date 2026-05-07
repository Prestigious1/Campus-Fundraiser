<?php
require_once 'includes/db.php';

$pdo = getDBConnection();
$errors = [];
$success = [];

// 1. Add ip_address column if not exists
try {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM fund_requests LIKE 'ip_address'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE fund_requests ADD COLUMN ip_address VARCHAR(45) NULL AFTER deadline");
        $success[] = "Added ip_address column to fund_requests table";
    } else {
        $success[] = "ip_address column already exists";
    }
} catch (Exception $e) {
    $errors[] = "Error: " . $e->getMessage();
}

// 2. Create admin user
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM admins");
    $stmt->execute();
    $result = $stmt->fetch();
    if ($result['cnt'] == 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (email, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin@cfrs.com', $hash, 'System Admin', 'super_admin']);
        $success[] = "Created admin user (admin@cfrs.com / admin123)";
    } else {
        $success[] = "Admin user already exists";
    }
} catch (Exception $e) {
    $errors[] = "Error: " . $e->getMessage();
}

// 3. Create uploads directory
$upload_dir = __DIR__ . '/uploads/documents/';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        $success[] = "Created uploads directory";
    } else {
        $errors[] = "Failed to create uploads directory";
    }
} else {
    $success[] = "Uploads directory already exists";
}
?>
<!DOCTYPE html>
<html>
<head><title>CFRS Setup Fix</title></head>
<body>
<h1>CFRS Database Fix</h1>
<?php if (!empty($success)): ?>
<h2>Success:</h2>
<ul>
<?php foreach ($success as $msg): ?>
<li><?php echo htmlspecialchars($msg); ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<h2>Errors:</h2>
<ul>
<?php foreach ($errors as $err): ?>
<li style="color:red"><?php echo htmlspecialchars($err); ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<p><a href="/fundraiser/">Go to Homepage</a></p>
<p><strong>Delete this file (setup_fix.php) after use for security!</strong></p>
</body>
</html>