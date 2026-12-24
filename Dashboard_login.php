<?php
require_once __DIR__ . '/config/session.php';

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/config/db.php';
    try {
        $user = query('SELECT id, fullname, studentid, email, phone, usertype FROM users WHERE id = ?',
                      [$_SESSION['user_id']])->fetch_assoc();
    } catch (mysqli_sql_exception $error) {
        databaseError($error);
    }
}

if (empty($user)) {
    unset($_SESSION['user_id']);
    if ($ajax) {
        jsonResponse(['success' => false, 'message' => 'Please log in.'], 401);
    }
    redirect('Login.php');
}

if (basename($_SERVER['SCRIPT_FILENAME']) === 'Dashboard_login.php') {
    redirect('Dashboard.php');
}
