<?php
// Use the same secure session settings across Login, Dashboard, AJAX and Logout.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $cookiePath = ($scriptDir === '/' || $scriptDir === '.')
        ? '/'
        : rtrim($scriptDir, '/') . '/';

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
