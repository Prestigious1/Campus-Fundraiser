<?php
/**
 * Global footer for CampusFund
 * Premium Design System implementation
 */
?>
<footer class="bg-body-tertiary border-top mt-auto pt-5 pb-4">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="bg-primary rounded-3 d-flex align-items-center justify-center text-white" style="width: 32px; height: 32px;">
                        <i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i>
                    </div>
                    <span class="fs-5 fw-bold tracking-tight">Campus<span class="text-primary">Fund</span></span>
                </div>
                <p class="text-body-secondary mb-4">Empowering students through transparent and verified crowdfunding. Building a brighter future, one degree at a time.</p>
                <div class="d-flex gap-3">
                    <a href="https://twitter.com/CampusFund" class="btn btn-outline-secondary p-2 rounded-circle" style="width: 36px; height: 36px; line-height: 1;" target="_blank">
                        <i data-lucide="twitter" style="width: 16px; height: 16px;"></i>
                    </a>
                    <a href="https://instagram.com/CampusFund" class="btn btn-outline-secondary p-2 rounded-circle" style="width: 36px; height: 36px; line-height: 1;" target="_blank">
                        <i data-lucide="instagram" style="width: 16px; height: 16px;"></i>
                    </a>
                    <a href="https://youtube.com/c/CampusFund" class="btn btn-outline-secondary p-2 rounded-circle" style="width: 36px; height: 36px; line-height: 1;" target="_blank">
                        <i data-lucide="youtube" style="width: 16px; height: 16px;"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="fw-bold mb-4">Platform</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="/fundraiser/" class="text-decoration-none text-body-secondary small">How it Works</a></li>
                    <li><a href="/fundraiser/donor/" class="text-decoration-none text-body-secondary small">Campaigns</a></li>
                    <li><a href="/fundraiser/register.php" class="text-decoration-none text-body-secondary small">Start Fundraising</a></li>
                </ul>
            </div>
            
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="fw-bold mb-4">Support</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="/fundraiser/pages/about.php" class="text-decoration-none text-body-secondary small">About Us</a></li>
                    <li><a href="/fundraiser/pages/transparency.php" class="text-decoration-none text-body-secondary small">Transparency Report</a></li>
                    <li><a href="/fundraiser/pages/help.php" class="text-decoration-none text-body-secondary small">Help Center</a></li>
                </ul>
            </div>
            
            <div class="col-lg-4 col-md-12">
                <h6 class="fw-bold mb-4">Stay Updated</h6>
                <p class="text-body-secondary small mb-3">Join our newsletter for impact updates and success stories.</p>
                <form class="input-group" id="newsletter-form">
                    <input type="email" id="newsletter-email" class="form-control rounded-start-3" placeholder="Email address" aria-label="Email address" required>
                    <button class="btn btn-primary rounded-end-3" type="submit">Join</button>
                </form>
                <div id="newsletter-msg" class="small mt-2"></div>
            </div>
        </div>
        
        <div class="pt-4 border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <p class="text-body-secondary small mb-0">&copy; <?php echo date('Y'); ?> CampusFund. All rights reserved.</p>
            <div class="d-flex gap-4">
                <a href="/fundraiser/pages/privacy.php" class="text-decoration-none text-body-secondary small">Privacy Policy</a>
                <a href="/fundraiser/pages/terms.php" class="text-decoration-none text-body-secondary small">Terms of Service</a>
                <a href="/fundraiser/admin/login.php" class="text-decoration-none text-body-secondary small fw-bold text-primary">Admin Access</a>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Global UI Enhancements
(function () {
    // Re-initialize Lucide icons (for dynamically added content)
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Form loading states
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        
        // Custom handler for newsletter
        if (form.id === 'newsletter-form') {
            e.preventDefault();
            var btn = form.querySelector('button[type="submit"]');
            var email = form.querySelector('#newsletter-email').value;
            var msgDiv = document.getElementById('newsletter-msg');
            
            if (btn.dataset.loading === '1') return;
            btn.dataset.loading = '1';
            btn.disabled = true;
            var original = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
            
            fetch('/fundraiser/subscribe.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'email=' + encodeURIComponent(email)
            })
            .then(res => res.json())
            .then(data => {
                msgDiv.innerHTML = data.message;
                msgDiv.className = 'small mt-2 ' + (data.status === 'success' ? 'text-success' : 'text-danger');
                if (data.status === 'success') form.reset();
            })
            .catch(() => {
                msgDiv.innerHTML = 'An error occurred. Please try again.';
                msgDiv.className = 'small mt-2 text-danger';
            })
            .finally(() => {
                btn.dataset.loading = '0';
                btn.disabled = false;
                btn.innerHTML = original;
            });
            return;
        }

        var btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        if (btn.dataset.loading === '1') return;
        btn.dataset.loading = '1';
        btn.disabled = true;
        var original = btn.innerHTML;
        btn.dataset.originalHtml = original;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Processing...';
    }, true);
})();
</script>
