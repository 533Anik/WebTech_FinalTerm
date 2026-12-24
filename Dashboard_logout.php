<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Dashboard.html");
    exit;
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 3600, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

session_destroy();

setcookie("remember_user", "", [
    "expires" => time() - 3600,
    "path" => "/Project_G2/",
    "httponly" => true,
    "samesite" => "Lax"
]);

header("Location: Login.php");
exit;