<?php
session_start();
require_once '../includes/auth.php';
$page_title = 'Help Center | CampusFund';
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
                    <h1 class="fw-bold mb-4 text-center">Help Center</h1>
                    
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item border-0 border-bottom mb-3 pb-3">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    How do I start a campaign?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body text-body-secondary">
                                    To start a campaign, you need to register with your student email, complete your profile, and click on "Submit New Request" in your dashboard. You will need to upload supporting documents like your student ID or fee invoice for verification.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item border-0 border-bottom mb-3 pb-3">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    Is my donation secure?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body text-body-secondary">
                                    Yes, all payments are processed securely through Paystack, an industry-leading payment gateway. We do not store your credit card information on our servers.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item border-0 border-bottom mb-3 pb-3">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    How long does verification take?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body text-body-secondary">
                                    Our compliance team typically reviews and verifies campaigns within 24-48 business hours, provided all uploaded documents are clear and valid.
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-5">
                        <p class="text-body-secondary">Still need help?</p>
                        <a href="mailto:support@campusfund.com" class="btn btn-outline-primary fw-bold px-4">Contact Support</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
