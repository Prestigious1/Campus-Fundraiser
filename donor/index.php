<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$pdo = getDBConnection();

$search_query = trim($_GET['q'] ?? '');

$sql = "
    SELECT fr.*, 
           s.matric_number, s.university, s.level,
           u.full_name, u.profile_image
    FROM fund_requests fr
    JOIN students s ON fr.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE fr.status = 'approved'
";

$params = [];
if ($search_query !== '') {
    $term = "%{$search_query}%";
    $sql .= " AND (fr.title LIKE ? OR fr.description LIKE ? OR s.university LIKE ? OR s.level LIKE ? OR u.full_name LIKE ?)";
    $params = [$term, $term, $term, $term, $term];
}

$sql .= " ORDER BY fr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$page_title = 'Verified Campaigns';
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once __DIR__ . '/../includes/head.php'; ?>
<body class="bg-body-tertiary">
    <?php require_once '../includes/nav.php'; ?>
    
    <main class="container py-5">
        <!-- Header -->
        <div class="row align-items-end mb-5">
            <div class="col-lg-7">
                <h1 class="fw-bold tracking-tight mb-2">Verified Campaigns</h1>
                <p class="text-body-secondary lead mb-0">Browse and support vetted educational requests from students across universities.</p>
            </div>
            <div class="col-lg-5 text-lg-end mt-4 mt-lg-0">
                <form method="GET" action="" class="input-group rounded-3 overflow-hidden shadow-sm border-0">
                    <span class="input-group-text bg-white border-0"><i data-lucide="search" style="width: 18px;"></i></span>
                    <input type="text" name="q" value="<?php echo e($search_query); ?>" class="form-control border-0 py-3" placeholder="Search by name, university or keyword...">
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Search</button>
                </form>
            </div>
        </div>
        
        <?php if (empty($requests)): ?>
            <div class="card shadow-2xl border-0 rounded-4 p-5 text-center">
                <div class="bg-body-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-4 mx-auto" style="width: 80px; height: 80px;">
                    <i data-lucide="inbox" class="text-muted" style="width: 40px; height: 40px;"></i>
                </div>
                <h2 class="fw-bold mb-2">No active campaigns</h2>
                <p class="text-body-secondary max-w-md mx-auto">There are currently no verified fund requests available for support. Please check back later or start your own campaign.</p>
                <div class="mt-4">
                    <a href="/fundraiser/" class="btn btn-primary rounded-3 px-4 py-2">Return Home</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($requests as $req):
                    $progress = ($req['amount_needed'] > 0) ? ($req['amount_raised'] / $req['amount_needed']) * 100 : 0;
                    $progress = min(100, round($progress));
                ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden card-hover">
                            <!-- Image / Thumbnail -->
                            <div class="position-relative">
                                <img src="https://images.unsplash.com/photo-1543269865-cbf427effbad?auto=format&w=600&q=80&fit=crop" class="card-img-top" style="height: 200px; object-fit: cover;" alt="Campaign">
                                <div class="position-absolute top-0 end-0 m-3 px-3 py-2 bg-white bg-opacity-90 backdrop-blur rounded-pill d-flex align-items-center gap-2 shadow-sm">
                                    <div class="bg-success rounded-circle p-1 d-flex align-items-center justify-content-center">
                                        <i data-lucide="check" class="text-white" style="width: 10px; height: 10px; stroke-width: 4;"></i>
                                    </div>
                                    <span class="small fw-bold text-uppercase tracking-wider" style="font-size: 0.65rem;">Verified</span>
                                </div>
                            </div>

                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <?php if (!empty($req['profile_image'])): ?>
                                        <img src="<?php echo e($req['profile_image']); ?>" class="rounded-circle border border-2 border-white shadow-sm" style="width: 28px; height: 28px; object-fit: cover;" alt="Avatar">
                                    <?php else: ?>
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                            <?php echo substr(e($req['full_name']), 0, 1); ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="small fw-bold text-body-secondary"><?php echo e($req['full_name']); ?></span>
                                </div>

                                <h5 class="fw-bold mb-3 line-clamp-2"><?php echo e($req['title']); ?></h5>
                                <p class="text-body-secondary small mb-4 line-clamp-3">
                                    <?php echo e(substr(strip_tags($req['description']), 0, 120)); ?>...
                                </p>

                                <div class="mt-auto pt-4 border-top">
                                    <div class="d-flex justify-content-between align-items-end mb-2">
                                        <div>
                                            <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.6rem;">Raised</p>
                                            <p class="fs-4 fw-bold text-primary mb-0"><?php echo formatNaira($req['amount_raised']); ?></p>
                                        </div>
                                        <div class="text-end">
                                            <p class="small text-body-secondary text-uppercase tracking-widest fw-bold mb-1" style="font-size: 0.6rem;">Goal</p>
                                            <p class="fw-bold text-body mb-0"><?php echo formatNaira($req['amount_needed']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="progress mb-4" style="height: 10px;">
                                        <div class="progress-bar bg-primary rounded-pill shadow-sm" style="width: <?php echo $progress; ?>%"></div>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-1 text-body-secondary small fw-bold">
                                            <i data-lucide="calendar" style="width: 14px;"></i>
                                            <?php echo date('M d', strtotime($req['deadline'])); ?>
                                        </div>
                                        <a href="/fundraiser/donor/donate.php?id=<?php echo $req['id']; ?>" class="btn btn-primary rounded-3 px-4 fw-bold shadow-sm">View & Donate</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
