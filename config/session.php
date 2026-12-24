<?php
date_default_timezone_set('Asia/Dhaka');

$cookie = [
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
];
session_name('aiub_campus');
session_set_cookie_params($cookie);
session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function escape($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($page) {
    header('Location: ' . $page, true, 303);
    exit;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function post($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) && !str_contains($value, "\0") ? $value : '';
}

function csrfField() {
    echo '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function flashMessage() {
    if (isset($_SESSION['notice'])) {
        echo '<p class="notice" role="status">' . escape($_SESSION['notice']) . '</p>';
        unset($_SESSION['notice']);
    }
}

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
    || ($_GET['format'] ?? '') === 'json';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], post('csrf'))) {
    $message = 'Your session expired. Reload the page and try again.';
    if ($ajax) {
        jsonResponse(['success' => false, 'message' => $message], 403);
    }
    http_response_code(403);
    exit($message);
}
