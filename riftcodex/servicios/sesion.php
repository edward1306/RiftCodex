<?php
if (!defined('RIFTCODEX_IS_HTTPS')) {
    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $httpsEnabled = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || $forwardedProto === 'https';

    define('RIFTCODEX_IS_HTTPS', $httpsEnabled);
}

if (!defined('RIFTCODEX_IS_LOCAL')) {
    $sessionHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $sessionHost = preg_replace('/:\d+$/', '', $sessionHost);
    define(
        'RIFTCODEX_IS_LOCAL',
        PHP_SAPI === 'cli' || in_array($sessionHost, ['', 'localhost', '127.0.0.1', '::1'], true)
    );
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', '3600');
    ini_set('session.cookie_lifetime', '0');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', RIFTCODEX_IS_HTTPS ? '1' : '0');

    $configuredSavePath = trim((string) session_save_path());
    if ($configuredSavePath === '' || !is_dir($configuredSavePath) || !is_writable($configuredSavePath)) {
        $temporaryPath = sys_get_temp_dir();
        if (is_dir($temporaryPath) && is_writable($temporaryPath)) {
            session_save_path($temporaryPath);
        }
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => RIFTCODEX_IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
