<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$pdo = getDBConnection();

// Get payment reference
$reference = $_GET['ref'] ?? '';
if (empty($reference)) {
    die('No payment reference provided.');
}

// Verify successful transaction
$stmt = $pdo->prepare("
    SELECT t.*, d.amount as donation_amount, d.donor_name, d.is_anonymous,
           fr.title as request_title, fr.id as request_id
    FROM transactions t
    JOIN donations d ON t.donation_id = d.id
    JOIN fund_requests fr ON d.fund_request_id = fr.id
    WHERE t.paystack_ref = ? AND t.status = 'success'
");
$stmt->execute([$reference]);
$transaction = $stmt->fetch();

if (!$transaction) {
    die('Payment not found or not successful.');
}

$page_title = 'Donation Successful';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-10 col-lg-7 col-xl-5">
                <div class="card shadow-2xl border-0 rounded-4 overflow-hidden text-center">
                    <div class="card-body p-4 p-md-5">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 100px; height: 100px;">
                            <i data-lucide="heart" style="width: 50px; height: 50px; fill: currentColor;"></i>
                        </div>
                        
                        <h1 class="fw-bold tracking-tight mb-2">Contribution Received!</h1>
                        <p class="text-body-secondary lead mb-5 px-lg-4">Your support makes a real difference. We've sent a receipt to your email address.</p>

                        <div class="p-4 bg-body-tertiary rounded-4 mb-5 border border-white border-opacity-20 text-start">
                            <div class="row g-3">
                                <div class="col-6">
                                    <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.6rem;">Amount</p>
                                    <p class="fw-bold mb-0 text-primary"><?php echo formatNaira($transaction['donation_amount']); ?></p>
                                </div>
                                <div class="col-6 text-end">
                                    <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.6rem;">Reference</p>
                                    <p class="small fw-bold mb-0 font-monospace text-truncate"><?php echo e($transaction['paystack_ref']); ?></p>
                                </div>
                                <div class="col-12 border-top pt-3 mt-3">
                                    <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.6rem;">For Campaign</p>
                                    <p class="fw-bold mb-0 line-clamp-1"><?php echo e($transaction['request_title']); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-3">
                            <a href="/fundraiser/donor/index.php" class="btn btn-primary-gradient py-3 rounded-3 shadow-lg fs-5">
                                Browse Other Campaigns
                            </a>
                            <div class="d-flex gap-2">
                                <a href="/fundraiser/donor/donate.php?id=<?php echo $transaction['request_id']; ?>" class="btn btn-outline-secondary py-3 rounded-3 flex-grow-1 fw-bold">
                                    Support Again
                                </a>
                                <a href="/fundraiser/index.php" class="btn btn-light border py-3 rounded-3 flex-grow-1 fw-bold">
                                    Return Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <p class="text-center text-body-secondary small mt-4">
                    <i data-lucide="shield-check" class="me-1" style="width: 14px;"></i> 
                    100% of your donation (minus payment processing fees) goes directly to the student's verified academic expenses.
                </p>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
