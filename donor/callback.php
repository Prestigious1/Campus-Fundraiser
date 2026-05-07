<?php
/**
 * Paystack Callback Handler — CampusFund
 *
 * CORRECT FLOW:
 * 1. Verify payment with Paystack API
 * 2. Only if status === 'success': insert donation + transaction + update amount_raised
 * 3. If failed/abandoned: do NOT insert anything — redirect to failure
 * 4. Idempotency check prevents duplicate processing on page-refresh
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/paystack.php';

$reference = trim($_GET['reference'] ?? '');
if (empty($reference)) {
    die('No payment reference provided.');
}

// ─────────────────────────────────────────────────────────────
// STEP 1 — Verify with Paystack API
// ─────────────────────────────────────────────────────────────
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/verify/" . rawurlencode($reference));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
    "Content-Type: application/json",
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response  = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || empty($response)) {
    unset($_SESSION['pending_donation']);
    header('Location: /fundraiser/donor/index.php?payment_failed=1');
    exit();
}

$result = json_decode($response, true);

// ─────────────────────────────────────────────────────────────
// STEP 2 — Check status is actually "success"
//          If NOT → clear session, redirect, DO NOT insert anything
// ─────────────────────────────────────────────────────────────
if (
    empty($result['status']) ||
    empty($result['data']['status']) ||
    $result['data']['status'] !== 'success'
) {
    unset($_SESSION['pending_donation']);
    header('Location: /fundraiser/donor/index.php?payment_failed=1');
    exit();
}

$paystack_data = $result['data'];

$pdo = getDBConnection();

// ─────────────────────────────────────────────────────────────
// STEP 3 — Idempotency: has this reference already been processed?
//          Handles page-refresh / double-callback safely
// ─────────────────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT id FROM transactions WHERE paystack_ref = ? AND status = 'success' LIMIT 1");
$stmt->execute([$reference]);
if ($stmt->fetch()) {
    // Already recorded — just redirect to success, no duplicate writes
    unset($_SESSION['pending_donation']);
    header("Location: /fundraiser/donor/success.php?ref=" . urlencode($reference));
    exit();
}

// ─────────────────────────────────────────────────────────────
// STEP 4 — Resolve donation data
//          Primary: session (same browser, guaranteed present)
//          Fallback: Paystack metadata (if session expired)
// ─────────────────────────────────────────────────────────────
$pd = $_SESSION['pending_donation'] ?? null;

if (!$pd || $pd['ref'] !== $reference) {
    // Session missing — reconstruct from Paystack metadata
    $meta = $paystack_data['metadata'] ?? [];
    $pd   = [
        'ref'             => $reference,
        'fund_request_id' => (int)($meta['fund_request_id'] ?? 0),
        'donor_id'        => $meta['donor_id'] ?? null,
        'donor_name'      => $meta['donor_name'] ?? 'Anonymous',
        'donor_email'     => $paystack_data['customer']['email'] ?? ($meta['donor_email'] ?? ''),
        'amount'          => (float)($meta['amount'] ?? ($paystack_data['amount'] / 100)),
        'is_anonymous'    => (int)($meta['is_anonymous'] ?? 0),
    ];
}

if (empty($pd['fund_request_id'])) {
    unset($_SESSION['pending_donation']);
    die("Could not determine fund request. Contact support with reference: " . htmlspecialchars($reference));
}

// ─────────────────────────────────────────────────────────────
// STEP 5 — Insert donation + transaction atomically
// ─────────────────────────────────────────────────────────────
try {
    $pdo->beginTransaction();

    // Insert the donation record (first time — payment is confirmed)
    $stmt = $pdo->prepare("
        INSERT INTO donations
            (fund_request_id, donor_id, donor_name, donor_email, amount, is_anonymous, transaction_ref)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $pd['fund_request_id'],
        $pd['donor_id'] ?: null,
        $pd['donor_name'],
        $pd['donor_email'],
        $pd['amount'],
        $pd['is_anonymous'],
        $reference,
    ]);
    $donation_id = $pdo->lastInsertId();

    // Insert verified transaction record
    $paid_at = isset($paystack_data['paid_at'])
        ? date('Y-m-d H:i:s', strtotime($paystack_data['paid_at']))
        : date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("
        INSERT INTO transactions (donation_id, paystack_ref, status, amount, currency, paid_at)
        VALUES (?, ?, 'success', ?, ?, ?)
    ");
    $stmt->execute([
        $donation_id,
        $reference,
        $paystack_data['amount'] / 100, // kobo → Naira
        $paystack_data['currency'] ?? 'NGN',
        $paid_at,
    ]);

    // Update fund request raised amount
    $stmt = $pdo->prepare("
        UPDATE fund_requests SET amount_raised = amount_raised + ? WHERE id = ?
    ");
    $stmt->execute([$pd['amount'], $pd['fund_request_id']]);

    $pdo->commit();

    // Post-commit: notifications (best-effort, non-fatal)
    try {
        sendDonationReceipt($donation_id);
        sendStudentNotification($pd['fund_request_id'], $pd['amount']);
        if ($pd['donor_id']) {
            createNotification(
                (int)$pd['donor_id'],
                'donation_receipt',
                'Donation Confirmed — CampusFund',
                'Your donation of ₦' . number_format($pd['amount'], 2) . ' was received. Ref: ' . $reference,
                $pd['donor_email'] ?: null
            );
        }
    } catch (Exception $notifEx) {
        // Notification failure must never block the success redirect
    }

    unset($_SESSION['pending_donation']);

    header("Location: /fundraiser/donor/success.php?ref=" . urlencode($reference));
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    unset($_SESSION['pending_donation']);
    // Log the error (production: write to error log)
    error_log("[CampusFund] callback.php error: " . $e->getMessage() . " | ref: $reference");
    die("A payment processing error occurred. Your card was NOT charged. Please contact support with reference: " . htmlspecialchars($reference));
}