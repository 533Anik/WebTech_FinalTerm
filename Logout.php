<?php
require __DIR__ . '/config/session.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1] + $cookie);
    // The optional remembered ID only fills in the next login form.
}
redirect('index.php');
