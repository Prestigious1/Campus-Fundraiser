<?php
/**
 * Navigation bar for CampusFund
 * Premium Design System implementation
 */
if (!function_exists('getUnreadNotificationCount')) {
    @require_once __DIR__ . '/functions.php';
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg sticky-top py-3 border-bottom shadow-sm">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2 group" href="/fundraiser/">
            <div class="bg-primary rounded-xl d-flex align-items-center justify-center text-white shadow-lg" style="width: 40px; height: 40px;">
                <i data-lucide="graduation-cap" style="width: 24px; height: 24px;"></i>
            </div>
            <span class="fs-4 fw-bold tracking-tight text-body">Campus<span class="text-primary">Fund</span></span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <i data-lucide="menu"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Center Links -->
            <ul class="navbar-nav mx-auto gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link px-3 fw-semibold <?php echo ($current_page == 'index.php') ? 'text-primary' : ''; ?>" href="/fundraiser/">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 fw-semibold" href="/fundraiser/donor/">Browse Campaigns</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 fw-semibold" href="/fundraiser/student/dashboard.php">Dashboard</a>
                    </li>
                <?php endif; ?>
                <?php if (isAdminLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 fw-semibold" href="/fundraiser/admin/dashboard.php">Admin Panel</a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right Actions -->
            <div class="d-flex align-items-center gap-3">
                <!-- Theme Toggle -->
                <button class="btn btn-link nav-link p-2 bg-body-secondary rounded-circle d-flex align-items-center justify-content-center" id="theme-toggle" aria-label="Toggle theme" style="width: 40px; height: 40px;">
                    <i data-lucide="sun" id="theme-icon-light" class="text-warning"></i>
                    <i data-lucide="moon" id="theme-icon-dark" class="text-primary d-none"></i>
                </button>

                <?php if (isLoggedIn() || isAdminLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary rounded-pill px-3 py-2 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i data-lucide="user-circle" style="width: 20px; height: 20px;"></i>
                            <span class="d-none d-sm-inline small fw-bold"><?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Account'); ?></span>
                            <i data-lucide="chevron-down" style="width: 14px; height: 14px;"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-3 p-2 rounded-4">
                            <?php if (isLoggedIn()): ?>
                                <li><a class="dropdown-item rounded-3 py-2" href="/fundraiser/student/profile.php"><i data-lucide="settings" class="me-2" style="width: 16px;"></i>Settings</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="/fundraiser/student/messages.php"><i data-lucide="message-square" class="me-2" style="width: 16px;"></i>Messages</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="/fundraiser/student/notifications.php">
                                    <i data-lucide="bell" class="me-2" style="width: 16px;"></i>Notifications
                                    <?php 
                                        $unread = getUnreadNotificationCount($_SESSION['user_id'] ?? 0);
                                        if ($unread > 0): 
                                    ?>
                                        <span class="badge rounded-pill bg-danger ms-2"><?php echo $unread; ?></span>
                                    <?php endif; ?>
                                </a></li>
                            <?php endif; ?>
                            <?php if (isAdminLoggedIn()): ?>
                                <li><a class="dropdown-item rounded-3 py-2" href="/fundraiser/admin/messages.php"><i data-lucide="message-square" class="me-2" style="width: 16px;"></i>Support Messages</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider opacity-50"></li>
                            <li><a class="dropdown-item rounded-3 py-2 text-danger fw-bold" href="/fundraiser/?logout=1"><i data-lucide="log-out" class="me-2" style="width: 16px;"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center gap-2">
                        <a href="/fundraiser/login.php" class="btn btn-link text-decoration-none text-body fw-bold">Login</a>
                        <a href="/fundraiser/register.php" class="btn btn-primary-gradient shadow-sm">Join Now</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
// Theme toggle and Lucide initialization
(function() {
    const themeToggle = document.getElementById('theme-toggle');
    const lightIcon = document.getElementById('theme-icon-light');
    const darkIcon = document.getElementById('theme-icon-dark');
    const htmlElement = document.documentElement;
    
    const updateIcons = (theme) => {
        if (theme === 'dark') {
            lightIcon.classList.add('d-none');
            darkIcon.classList.remove('d-none');
        } else {
            lightIcon.classList.remove('d-none');
            darkIcon.classList.add('d-none');
        }
    };

    const savedTheme = localStorage.getItem('cfrs-theme') || 'light';
    htmlElement.setAttribute('data-bs-theme', savedTheme);
    updateIcons(savedTheme);
    
    themeToggle.addEventListener('click', function() {
        const currentTheme = htmlElement.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        htmlElement.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('cfrs-theme', newTheme);
        updateIcons(newTheme);
    });

    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
})();
</script>
