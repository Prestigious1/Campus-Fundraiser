<?php
/**
 * Shared <head> include for CFRS pages.
 * - Loads Bootstrap 5 CSS
 * - Applies dark/light theme early (prevents flash)
 *
 * Usage:
 *   $page_title = 'Login';
 *   require_once __DIR__ . '/head.php';
 */
if (!isset($page_title) || trim((string)$page_title) === '') {
    $page_title = 'CFRS';
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?> | CampusFund</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/fundraiser/assets/css/main.css" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
    (function () {
        try {
            var theme = localStorage.getItem('cfrs-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme);
        } catch (e) {}
    })();
    </script>
</head>
