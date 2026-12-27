<?php


require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_error) {
    http_response_code(500);
    exit('Database connection is unavailable. Check config/db.php.');
}

$conn->set_charset('utf8mb4');
