<?php
/**
 * Paystack configuration shared by donate + callback.
 *
 * Priority:
 * 1) Environment variables:
 *    - PAYSTACK_PUBLIC_KEY
 *    - PAYSTACK_SECRET_KEY
 * 2) Local file (not committed): includes/config.local.php
 *    return ['paystack_public_key' => '...', 'paystack_secret_key' => '...'];
 * 3) Legacy dev defaults (keeps XAMPP installs working if no config is provided)
 */

if (!function_exists('cfrs_env')) {
    function cfrs_env($key) {
        $v = getenv($key);
        if ($v !== false && $v !== '') {
            return $v;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return '';
    }
}

if (!function_exists('cfrs_load_local_config')) {
    function cfrs_load_local_config() {
        static $cfg = null;
        if ($cfg !== null) {
            return $cfg;
        }
        $path = __DIR__ . '/config.local.php';
        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $cfg = $loaded;
                return $cfg;
            }
        }
        $cfg = [];
        return $cfg;
    }
}

$local = cfrs_load_local_config();

$pk = cfrs_env('PAYSTACK_PUBLIC_KEY');
$sk = cfrs_env('PAYSTACK_SECRET_KEY');

if ($pk === '' && isset($local['paystack_public_key'])) {
    $pk = (string)$local['paystack_public_key'];
}
if ($sk === '' && isset($local['paystack_secret_key'])) {
    $sk = (string)$local['paystack_secret_key'];
}

// Legacy dev fallbacks (remove by setting env/local config in production)
if ($pk === '') {
    $pk = 'pk_test_83ef8fccf44fbd3e1b7deaa205534014cd98b7f9';
}
if ($sk === '') {
    $sk = 'sk_test_3a0edcb3983ac09a5147cc1492afdb57e77f5910';
}

if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', $pk);
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', $sk);
}
