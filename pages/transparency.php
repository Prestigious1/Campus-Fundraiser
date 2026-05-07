<?php
session_start();
require_once '../includes/auth.php';
$page_title = 'Transparency Report | CampusFund';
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
                    <div class="text-center mb-5">
                        <div class="bg-primary-subtle rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i data-lucide="shield-check" class="text-primary" style="width: 40px; height: 40px;"></i>
                        </div>
                        <h1 class="fw-bold">Transparency Report</h1>
                        <p class="lead text-body-secondary">Our commitment to accountability and trust.</p>
                    </div>
                    
                    <div class="mb-4">
                        <h4 class="fw-bold">Verification Process</h4>
                        <p>Every student campaign on CampusFund undergoes a rigorous verification process. We review student ID cards, admission letters, and fee invoices to ensure authenticity. Campaigns are only approved once all documents are verified by our compliance team.</p>
                    </div>

                    <div class="mb-4">
                        <h4 class="fw-bold">Fund Disbursement</h4>
                        <p>To ensure funds are used as intended, we prioritize direct disbursements to educational institutions whenever possible. When direct institutional payment is not feasible, we require students to upload receipts proving the funds were used for academic expenses.</p>
                    </div>

                    <div class="mb-4">
                        <h4 class="fw-bold">Fraud Prevention</h4>
                        <p>We actively monitor campaigns and donations for suspicious activity. We log IP addresses and employ automated systems alongside manual review to detect and prevent fraud.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
