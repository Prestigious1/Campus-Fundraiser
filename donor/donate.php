<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/paystack.php';
require_once '../includes/functions.php';

$pdo = getDBConnection();

// Get fund request ID
$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$request_id) {
    die('Invalid request ID.');
}

// Fetch approved fund request
$stmt = $pdo->prepare("
    SELECT fr.*, 
           s.matric_number, s.university, s.level, s.department, s.faculty,
           u.full_name as student_name, u.profile_image
    FROM fund_requests fr
    JOIN students s ON fr.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE fr.id = ? AND fr.status = 'approved'
");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    die('Fund request not found or not approved for donations.');
}

// Fetch documents
$stmt = $pdo->prepare("SELECT * FROM documents WHERE fund_request_id = ?");
$stmt->execute([$request_id]);
$documents = $stmt->fetchAll();

$error = '';
$success = '';

// If returning from a redirect with a reference — read from session (no DB hit)
$reference = $_GET['ref'] ?? '';
$reference = is_string($reference) ? trim($reference) : '';
if ($reference !== '') {
    $pd = $_SESSION['pending_donation'] ?? null;
    if ($pd && $pd['ref'] === $reference) {
        $paystack_config = [
            'public_key'   => PAYSTACK_PUBLIC_KEY,
            'email'        => $pd['donor_email'],
            'amount'       => (float)$pd['amount'] * 100, // convert to kobo
            'reference'    => $reference,
            'callback_url' => 'http://localhost/fundraiser/donor/callback.php',
            'metadata'     => [
                'donor_name'      => $pd['donor_name'],
                'donor_email'     => $pd['donor_email'],
                'donor_id'        => $pd['donor_id'],
                'fund_request_id' => (int)$pd['fund_request_id'],
                'amount'          => $pd['amount'],
                'is_anonymous'    => $pd['is_anonymous'],
            ],
        ];
    }
}

// Handle donation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $donor_name = filter_input(INPUT_POST, 'donor_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $donor_email = filter_input(INPUT_POST, 'donor_email', FILTER_SANITIZE_EMAIL);
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

    if ($amount <= 0) {
        $error = 'Donation amount must be greater than 0.';
    } elseif (empty($donor_email) || !filter_var($donor_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email address is required.';
    } elseif (empty($donor_name)) {
        $error = 'Full name is required.';
    } else {
        $transaction_ref = 'CFRS_' . uniqid('', true) . '_' . time();
        $donor_id = isLoggedIn() ? $_SESSION['user_id'] : null;

        // Store in session — DO NOT insert to DB until Paystack confirms success
        $_SESSION['pending_donation'] = [
            'ref'             => $transaction_ref,
            'fund_request_id' => (int)$request_id,
            'donor_id'        => $donor_id,
            'donor_name'      => $donor_name,
            'donor_email'     => $donor_email,
            'amount'          => $amount,
            'is_anonymous'    => $is_anonymous,
        ];

        header('Location: /fundraiser/donor/donate.php?id=' . (int)$request_id . '&ref=' . urlencode($transaction_ref));
        exit();
    }
}

$page_title = $request['title'];
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    <script src="https://js.paystack.co/v1/inline.js"></script>
    
    <main class="container py-5">
        <div class="mb-4">
            <a href="/fundraiser/donor/index.php" class="btn btn-link text-decoration-none text-body small fw-bold p-0 d-flex align-items-center gap-2">
                <i data-lucide="arrow-left" style="width: 16px;"></i> Back to Campaigns
            </a>
        </div>

        <div class="row g-5">
            <!-- Main Content -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
                    <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&w=1200&q=80&fit=crop" class="card-img-top" style="height: 400px; object-fit: cover;" alt="Campaign Header">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="bg-primary-subtle text-primary rounded-pill px-3 py-1 small fw-bold text-uppercase tracking-wider border border-primary-subtle">
                                <i data-lucide="shield-check" style="width: 14px;"></i> Verified Request
                            </div>
                            <div class="text-body-secondary small fw-bold d-flex align-items-center gap-2">
                                <i data-lucide="calendar" style="width: 14px;"></i>
                                Ends on <?php echo date('M d, Y', strtotime($request['deadline'])); ?>
                            </div>
                        </div>

                        <h1 class="fw-bold tracking-tight mb-4"><?php echo e($request['title']); ?></h1>
                        
                        <div class="d-flex align-items-center gap-3 mb-5 p-3 bg-body-tertiary rounded-4 border">
                            <?php if (!empty($request['profile_image'])): ?>
                                <img src="<?php echo e($request['profile_image']); ?>" class="rounded-circle border border-2 border-white shadow-sm" style="width: 56px; height: 56px; object-fit: cover;" alt="Student">
                            <?php else: ?>
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 56px; height: 56px; font-size: 1.5rem;">
                                    <?php echo substr(e($request['student_name']), 0, 1); ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h6 class="fw-bold mb-1"><?php echo e($request['student_name']); ?></h6>
                                <p class="text-body-secondary small mb-0"><?php echo e($request['university']); ?> • <?php echo e($request['department']); ?> • <?php echo e($request['level']); ?> Level</p>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3">About this Request</h5>
                        <div class="text-body-secondary leading-relaxed mb-5">
                            <?php echo nl2br(e($request['description'])); ?>
                        </div>

                        <!-- Documents Preview -->
                        <h5 class="fw-bold mb-3">Verification Documents</h5>
                        <div class="row g-3 mb-5">
                            <?php if(empty($documents)): ?>
                                <div class="col-12">
                                    <p class="text-muted small italic">No documents uploaded yet. Student identity has been verified through institutional records.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach($documents as $doc): ?>
                                    <div class="col-6 col-md-4">
                                        <div class="p-3 border rounded-3 bg-body-tertiary d-flex align-items-center gap-3 hover-shadow transition-all">
                                            <div class="bg-white rounded-3 p-2 shadow-sm text-primary">
                                                <i data-lucide="file-text" style="width: 24px;"></i>
                                            </div>
                                            <div class="overflow-hidden">
                                                <p class="small fw-bold mb-0 text-truncate"><?php echo ucfirst(str_replace('_', ' ', $doc['file_type'])); ?></p>
                                                <a href="/fundraiser/<?php echo $doc['file_path']; ?>" target="_blank" class="small text-primary text-decoration-none fw-semibold">View File</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar / Donation Panel -->
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 100px;">
                    <div class="card border-0 shadow-2xl rounded-4 mb-4 overflow-hidden">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-end mb-2">
                                <div>
                                    <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.65rem;">Amount Raised</p>
                                    <p class="h2 fw-bold text-primary mb-0"><?php echo formatNaira($request['amount_raised']); ?></p>
                                </div>
                                <div class="text-end">
                                    <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.65rem;">Goal</p>
                                    <p class="h5 fw-bold mb-0"><?php echo formatNaira($request['amount_needed']); ?></p>
                                </div>
                            </div>

                            <?php 
                                $progress = ($request['amount_needed'] > 0) ? ($request['amount_raised'] / $request['amount_needed']) * 100 : 0;
                                $progress = min(100, round($progress));
                            ?>
                            <div class="progress mb-4" style="height: 12px;">
                                <div class="progress-bar bg-primary rounded-pill shadow-sm" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                            
                            <div class="p-3 bg-primary bg-opacity-10 rounded-3 mb-4 d-flex align-items-center gap-3">
                                <i data-lucide="info" class="text-primary" style="width: 20px;"></i>
                                <span class="small fw-semibold text-primary"><?php echo $progress; ?>% of goal reached by the community.</span>
                            </div>

                            <hr class="my-4 opacity-50">

                            <h5 class="fw-bold mb-4">Support Marcus</h5>

                            <?php if ($error): ?>
                                <div class="alert alert-danger small rounded-3 border-0 bg-danger-subtle text-danger mb-4"><?php echo e($error); ?></div>
                            <?php endif; ?>

                            <form method="POST" id="donation-form" class="vstack gap-3">
                                <div>
                                    <label for="amount" class="form-label small fw-bold text-uppercase tracking-wider">Amount ($)</label>
                                    <input type="number" class="form-control rounded-3 py-2" id="amount" name="amount" min="1" step="0.01" required
                                           value="<?php echo isset($_POST['amount']) ? e($_POST['amount']) : ''; ?>" placeholder="Enter amount">
                                </div>
                                <div>
                                    <label for="donor_name" class="form-label small fw-bold text-uppercase tracking-wider">Full Name</label>
                                    <input type="text" class="form-control rounded-3 py-2" id="donor_name" name="donor_name" required
                                           value="<?php echo isLoggedIn() ? e($_SESSION['user_name']) : (isset($_POST['donor_name']) ? e($_POST['donor_name']) : ''); ?>">
                                </div>
                                <div>
                                    <label for="donor_email" class="form-label small fw-bold text-uppercase tracking-wider">Email Address</label>
                                    <input type="email" class="form-control rounded-3 py-2" id="donor_email" name="donor_email" required
                                           value="<?php echo isLoggedIn() ? e($_SESSION['user_email']) : (isset($_POST['donor_email']) ? e($_POST['donor_email']) : ''); ?>">
                                </div>
                                <div class="form-check small mt-2">
                                    <input class="form-check-input" type="checkbox" id="is_anonymous" name="is_anonymous" value="1">
                                    <label class="form-check-label text-body-secondary" for="is_anonymous">Make my donation anonymous</label>
                                </div>

                                <button type="submit" class="btn btn-primary-gradient w-100 py-3 rounded-3 shadow-lg fs-5 mt-3" id="pay-button">
                                    Donate Now
                                </button>
                                <p class="text-center text-body-secondary mt-3" style="font-size: 0.7rem;">
                                    <i data-lucide="shield" style="width: 10px;"></i> Secure payment powered by Paystack
                                </p>
                            </form>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <i data-lucide="share-2" class="text-primary mb-2 mx-auto" style="width: 24px;"></i>
                        <p class="small fw-bold mb-0">Help by sharing this campaign</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($paystack_config)): ?>
        <script>
            function payWithPaystack() {
                const config = <?php echo json_encode($paystack_config); ?>;
                var handler = PaystackPop.setup({
                    key: config.public_key,
                    email: config.email,
                    amount: config.amount,
                    ref: config.reference,
                    callback: function(response) {
                        window.location.href = config.callback_url + '?reference=' + response.reference;
                    },
                    onClose: function() {
                        // Optional: alert('Payment window closed.');
                    }
                });
                handler.openIframe();
            }
            
            document.getElementById('pay-button').addEventListener('click', function(e) {
                e.preventDefault();
                payWithPaystack();
            });

            window.addEventListener('load', function() {
                // If the URL has ref, it means the server just created the record and redirected back
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.has('ref')) {
                    payWithPaystack();
                }
            });
        </script>
        <?php endif; ?>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
