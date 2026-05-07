<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Handle logout first (before any redirects)
if (isset($_GET['logout'])) {
    logout();
    header('Location: /fundraiser/index.php');
    exit();
}

$pdo = getDBConnection();

$stats = [
    'total_donations' => 0,
    'verified_students' => 0,
    'total_campaigns' => 0,
    'success_rate' => 0
];

// Total Donations
$stmt = $pdo->query("SELECT SUM(amount) as total FROM donations");
$stats['total_donations'] = $stmt->fetch()['total'] ?? 0;

// Verified Students (all students are verified upon profile creation)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
$stats['verified_students'] = $stmt->fetch()['count'] ?? 0;

// Campaigns
$stmt = $pdo->query("SELECT COUNT(*) as count FROM fund_requests");
$total_campaigns = $stmt->fetch()['count'] ?? 0;
$stats['total_campaigns'] = $total_campaigns;

// Success Rate (approved / total)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM fund_requests WHERE status = 'approved'");
$approved = $stmt->fetch()['count'] ?? 0;

if ($total_campaigns > 0) {
    $stats['success_rate'] = round(($approved / $total_campaigns) * 100, 1);
} else {
    $stats['success_rate'] = 0;
}



$featured_campaigns = getApprovedRequests(3);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<?php $page_title = 'Support Verified Students'; require_once __DIR__ . '/includes/head.php'; ?>
<body class="d-flex flex-column min-vh-100">
    <?php require_once 'includes/nav.php'; ?>

    <!-- Hero Section -->
    <section class="py-5 py-lg-10 overflow-hidden">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 text-center text-lg-start">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-primary-subtle text-primary rounded-pill small fw-bold text-uppercase tracking-wider border border-primary-subtle mb-4">
                        <i data-lucide="shield-check" style="width: 16px;"></i> Trusted by 450+ Universities
                    </div>
                    <h1 class="display-3 fw-bold mb-4 tracking-tight leading-tight">
                        Support <span class="text-gradient">Verified</span> Students in Need
                    </h1>
                    <p class="lead text-body-secondary mb-5 max-w-xl">
                        The most transparent crowdfunding platform for education. We connect deserving students with a community of donors committed to changing lives.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start">
                        <a href="/fundraiser/register.php" class="btn btn-primary-gradient btn-lg shadow-lg">Start Fundraising</a>
                        <a href="/fundraiser/donor/" class="btn btn-outline-secondary btn-lg">Donate Now</a>
                    </div>
                    <div class="d-flex align-items-center justify-content-center justify-content-lg-start gap-4 mt-5 opacity-75">
                        <div class="d-flex align-items-center gap-2">
                            <i data-lucide="lock" style="width: 18px;"></i>
                            <span class="small fw-bold text-uppercase tracking-tighter">Secure Transfers</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i data-lucide="user-check" style="width: 18px;"></i>
                            <span class="small fw-bold text-uppercase tracking-tighter">Identity Verified</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 position-relative">
                    <!-- Background blobs -->
                    <div class="position-absolute top-0 end-0 bg-primary-subtle rounded-circle blur-3xl animate-pulse-subtle" style="width: 300px; height: 300px; margin-right: -100px; margin-top: -50px; z-index: -1;"></div>
                    <div class="position-absolute bottom-0 start-0 bg-success-subtle rounded-circle blur-3xl animate-pulse-subtle" style="width: 250px; height: 250px; margin-left: -50px; margin-bottom: -50px; z-index: -1;"></div>
                    
                    <div class="card border-8 border-white shadow-2xl overflow-hidden rounded-3xl">
                        <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&w=800&q=80&fit=crop" alt="Students" class="img-fluid" style="height: 500px; object-fit: cover;">
                        <div class="card-img-overlay d-flex flex-column justify-content-end p-4">
                            <div class="bg-body-secondary bg-opacity-75 backdrop-blur-md p-4 rounded-4 shadow-lg border border-white border-opacity-20">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="position-relative">
                                        <img src="https://i.pravatar.cc/100?u=student" class="rounded-3 border border-primary" style="width: 48px; height: 48px;">
                                        <div class="position-absolute top-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 14px; height: 14px; margin-top: -5px; margin-right: -5px;"></div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-bold">Marcus Thompson</h6>
                                        <p class="small text-body-secondary mb-0">Computer Science • Stanford</p>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-primary">$8,420</div>
                                        <div class="small text-muted" style="font-size: 0.65rem;">GOAL: $12,000</div>
                                    </div>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar" role="progressbar" style="width: 70%;" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Trust Stats -->
    <section class="py-5">
        <div class="container">
            <div class="bg-dark rounded-4 p-5 position-relative overflow-hidden text-white shadow-lg">
                <div class="position-absolute top-0 end-0 bg-primary opacity-25 rounded-circle blur-3xl" style="width: 400px; height: 400px; margin-right: -150px; margin-top: -150px;"></div>
                <div class="row g-4 text-center position-relative z-1">
                    <div class="col-6 col-lg-3">
                        <h2 class="display-5 fw-bold mb-0"><?php echo formatNaira($stats['total_donations']); ?></h2>
                        <p class="small text-white-50 text-uppercase tracking-widest mt-2 mb-0">Total Donations</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <h2 class="display-5 fw-bold mb-0"><?php echo number_format($stats['verified_students']); ?></h2>
                        <p class="small text-white-50 text-uppercase tracking-widest mt-2 mb-0">Verified Students</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <h2 class="display-5 fw-bold mb-0"><?php echo number_format($stats['total_campaigns']); ?></h2>
                        <p class="small text-white-50 text-uppercase tracking-widest mt-2 mb-0">Campaigns</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <h2 class="display-5 fw-bold mb-0"><?php echo $stats['success_rate']; ?>%</h2>
                        <p class="small text-white-50 text-uppercase tracking-widest mt-2 mb-0">Success Rate</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How it Works -->
    <section id="how-it-works" class="py-10">
        <div class="container">
            <div class="text-center mb-5 max-w-2xl mx-auto">
                <h2 class="fw-bold mb-3">Simple 3-Step Process</h2>
                <p class="text-body-secondary lead">We've streamlined the fundraising journey to ensure students get support quickly and transparently.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <div class="bg-primary-subtle rounded-4 p-4 d-inline-flex align-items-center justify-content-center mb-4 transition-all hover-shadow" style="width: 80px; height: 80px;">
                        <i data-lucide="user-plus" class="text-primary" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h4 class="fw-bold mb-3">1. Register</h4>
                    <p class="text-body-secondary px-lg-4">Create your official student profile and link your university email for immediate verification.</p>
                </div>
                <div class="col-md-4 text-center">
                    <div class="bg-success-subtle rounded-4 p-4 d-inline-flex align-items-center justify-content-center mb-4 transition-all hover-shadow" style="width: 80px; height: 80px;">
                        <i data-lucide="file-text" class="text-success" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h4 class="fw-bold mb-3">2. Submit</h4>
                    <p class="text-body-secondary px-lg-4">Upload your tuition invoices or expense proofs. Our team reviews every single document.</p>
                </div>
                <div class="col-md-4 text-center">
                    <div class="bg-warning-subtle rounded-4 p-4 d-inline-flex align-items-center justify-content-center mb-4 transition-all hover-shadow" style="width: 80px; height: 80px;">
                        <i data-lucide="heart-handshake" class="text-warning" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h4 class="fw-bold mb-3">3. Receive Support</h4>
                    <p class="text-body-secondary px-lg-4">Once verified, your campaign goes live. Funds are applied directly to your expenses securely.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Campaigns -->
    <section id="campaigns" class="py-10 bg-body-tertiary">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-end gap-3 mb-5">
                <div>
                    <h2 class="fw-bold mb-2">Featured Campaigns</h2>
                    <p class="text-body-secondary">Support these students reaching their educational milestones.</p>
                </div>
                <a href="/fundraiser/donor/" class="btn btn-outline-secondary d-flex align-items-center gap-2 rounded-3 px-4">
                    Browse All <i data-lucide="chevron-right" style="width: 16px;"></i>
                </a>
            </div>

            <?php if (empty($featured_campaigns)): ?>
                <div class="text-center py-5">
                    <i data-lucide="inbox" class="text-muted mb-3" style="width: 48px; height: 48px;"></i>
                    <p class="text-muted">No active campaigns at the moment. Check back soon!</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($featured_campaigns as $campaign): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card h-100 card-hover border-0 shadow-sm overflow-hidden">
                                <div class="position-relative">
                                    <img src="https://images.unsplash.com/photo-1517486808906-6ca8b3f04846?auto=format&w=600&q=80&fit=crop" class="card-img-top" alt="Campaign" style="height: 200px; object-fit: cover;">
                                    <div class="position-absolute top-0 end-0 m-3 badge bg-white bg-opacity-75 backdrop-blur text-dark d-flex align-items-center gap-1 shadow-sm">
                                        <i data-lucide="shield-check" class="text-primary" style="width: 14px;"></i> Verified
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <?php if (!empty($campaign['profile_image'])): ?>
                                            <img src="<?php echo e($campaign['profile_image']); ?>" class="rounded-circle shadow-sm" style="width: 24px; height: 24px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 24px; height: 24px; font-size: 0.65rem;">
                                                <?php echo substr(e($campaign['student_name']), 0, 1); ?>
                                            </div>
                                        <?php endif; ?>
                                        <span class="small fw-semibold text-muted"><?php echo e($campaign['student_name']); ?></span>
                                    </div>
                                    <h5 class="card-title fw-bold mb-4 line-clamp-2"><?php echo e($campaign['title']); ?></h5>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <p class="small text-muted mb-0 text-uppercase tracking-wider">Raised</p>
                                            <p class="fs-4 fw-bold text-primary mb-0"><?php echo formatNaira($campaign['amount_raised']); ?></p>
                                        </div>
                                        <div class="col-6 text-end">
                                            <p class="small text-muted mb-0 text-uppercase tracking-wider">Goal</p>
                                            <p class="fw-bold mb-0"><?php echo formatNaira($campaign['amount_needed']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <?php 
                                        $percent = ($campaign['amount_needed'] > 0) ? min(100, round(($campaign['amount_raised'] / $campaign['amount_needed']) * 100)) : 0;
                                    ?>
                                    <div class="progress mb-4" style="height: 8px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $percent; ?>%;" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>

                                    <a href="/fundraiser/donor/donate.php?id=<?php echo $campaign['id']; ?>" class="btn btn-primary w-100 py-3 fw-bold">Donate Now</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
