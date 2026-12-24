<?php
require_once __DIR__ . '/session.php';

function databaseError($error) {
    global $ajax;
    error_log($error->getMessage());
    $message = 'Database unavailable. Check config/db.php and import campus_lost_found_full.sql.';
    if ($ajax) {
        jsonResponse(['success' => false, 'message' => $message], 500);
    }
    http_response_code(500);
    exit($message);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(
        getenv('DB_HOST') ?: 'localhost',
        getenv('DB_USER') ?: 'root',
        (string) getenv('DB_PASS'),
        getenv('DB_NAME') ?: 'campus_lost_found'
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
    databaseError($error);
}

function query($sql, $values = []) {
    global $conn;
    $stmt = $conn->prepare($sql);
    $stmt->execute($values);
    return $stmt->field_count ? $stmt->get_result() : $stmt->affected_rows;
}
