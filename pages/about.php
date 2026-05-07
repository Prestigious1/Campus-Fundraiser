<?php
session_start();
require_once '../includes/auth.php';
$page_title = 'About Us | CampusFund';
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
                    <h1 class="fw-bold mb-4">About CampusFund</h1>
                    <p class="lead text-body-secondary mb-4">Empowering students through transparent, verified crowdfunding.</p>
                    
                    <div class="mb-4">
                        <h4 class="fw-bold">Our Mission</h4>
                        <p>We believe that financial barriers should never prevent a dedicated student from achieving their educational goals. CampusFund was built to provide a secure, transparent platform where verified students can receive the support they need to succeed.</p>
                    </div>

                    <div class="mb-4">
                        <h4 class="fw-bold">How We Work</h4>
                        <p>Unlike generic crowdfunding platforms, CampusFund is built specifically for educational needs. Every student campaign is verified by our team. We confirm university enrollment, review submitted invoices, and ensure that funds go towards legitimate academic expenses.</p>
                    </div>

                    <div>
                        <h4 class="fw-bold">Contact Us</h4>
                        <p>Have questions? Reach out to our team at <strong>support@campusfund.com</strong>.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
