
<?php

// Start the session
session_start();

// Remove all session variables
$_SESSION = [];

// Delete the session cookie
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 3600,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Delete the Remember Me cookie
setcookie("remember_user", "", [
    "expires" => time() - 3600,
    "path" => "/Project_G2/",
    "httponly" => true,
    "samesite" => "Lax"
]);

// Redirect to Login page
header("Location: Login.php");
exit();

?>
