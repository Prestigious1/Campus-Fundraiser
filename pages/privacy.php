<?php
session_start();
require_once '../includes/auth.php';
$page_title = 'Privacy Policy | CampusFund';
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
                    <h1 class="fw-bold mb-4">Privacy Policy</h1>
                    <p class="text-muted mb-4">Last updated: <?php echo date('F d, Y'); ?></p>
                    
                    <p>At CampusFund, we take your privacy seriously. This policy explains how we collect, use, and protect your personal information.</p>
                    
                    <h4 class="fw-bold mt-4">1. Information We Collect</h4>
                    <p>We collect information you provide directly to us when you create an account, submit a fund request, or make a donation. This includes your name, email address, university details, and uploaded documents for verification.</p>

                    <h4 class="fw-bold mt-4">2. How We Use Your Information</h4>
                    <p>We use the information we collect to verify student identities, process donations, communicate with you, and improve our services. Documents uploaded for verification are reviewed securely and never shared publicly.</p>

                    <h4 class="fw-bold mt-4">3. Data Security</h4>
                    <p>We implement robust security measures to protect your personal information from unauthorized access, alteration, or disclosure. Payment information is handled securely by our payment processor (Paystack) and is not stored on our servers.</p>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
