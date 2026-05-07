<?php
require_once 'includes/db.php';
$pdo = getDBConnection();

$pdo->exec("
ALTER TABLE message_replies DROP FOREIGN KEY message_replies_ibfk_2;
ALTER TABLE message_replies ADD COLUMN sender_type ENUM('user', 'admin') DEFAULT 'user' AFTER sender_id;
");

echo "Message replies table updated.";
