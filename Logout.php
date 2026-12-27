<?php
require_once __DIR__ . '/config/session.php';

$cookieParams = session_get_cookie_params();
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$cookiePath = ($scriptDir === '/' || $scriptDir === '.') ? '/' : rtrim($scriptDir, '/') . '/';
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

// Clear all session data and expire the session cookie.
$_SESSION = [];
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cookieParams['path'] ?: $cookiePath,
    'secure' => $cookieParams['secure'] || $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Clear the Remember Me cookie using the same project-relative path.
setcookie('remember_user', '', [
    'expires' => time() - 3600,
    'path' => $cookiePath,
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_destroy();
header('Location: Login.php');
exit;
