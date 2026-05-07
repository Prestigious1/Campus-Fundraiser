<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    if (!$email) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
        exit;
    }

    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("INSERT INTO email_subscribers (email) VALUES (?)");
        $stmt->execute([$email]);
        echo json_encode(['status' => 'success', 'message' => 'Successfully subscribed!']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Integrity constraint violation (duplicate)
            echo json_encode(['status' => 'success', 'message' => 'You are already subscribed!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'An error occurred.']);
        }
    }
}
