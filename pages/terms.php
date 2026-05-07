<?php
session_start();
require_once '../includes/auth.php';
$page_title = 'Terms of Service | CampusFund';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once '../includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>

    <main class="container flex-grow-1 py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 rounded-4 p-5">
                    <h1 class="fw-bold mb-4">Terms of Service</h1>
                    <p class="text-muted mb-4">Last updated: <?php echo date('F d, Y'); ?></p>
                    
                    <h4 class="fw-bold mt-4">1. Acceptance of Terms</h4>
                    <p>By accessing or using CampusFund, you agree to be bound by these Terms of Service. If you do not agree, please do not use our platform.</p>

                    <h4 class="fw-bold mt-4">2. Student Campaigns</h4>
                    <p>Students must provide accurate, truthful information when creating a campaign. Funds raised must be used strictly for the educational purposes stated in the campaign. We reserve the right to verify documents and reject campaigns that violate our policies.</p>

                    <h4 class="fw-bold mt-4">3. Donations</h4>
                    <p>All donations made through CampusFund are final and non-refundable, except in cases of fraud or platform error. We process donations securely through verified third-party payment gateways.</p>
                    
                    <h4 class="fw-bold mt-4">4. Platform Fees</h4>
                    <p>CampusFund does not charge a platform fee. However, standard payment processing fees (e.g., Paystack fees) are deducted from the donation amount before it is disbursed to the student.</p>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
