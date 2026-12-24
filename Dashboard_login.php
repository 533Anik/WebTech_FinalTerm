<?php
// Login check used by the dashboard
session_start();

$isDirectVisit = basename($_SERVER["SCRIPT_FILENAME"]) === basename(__FILE__);

if (!isset($_SESSION["user_id"])) {
    if ($isDirectVisit) {
        header("Location: Login.php");
    } else {
        http_response_code(401);
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["success" => false, "message" => "Please log in."]);
    }
    exit;
}

if ($isDirectVisit) {
    header("Location: Dashboard.html");
    exit;
}