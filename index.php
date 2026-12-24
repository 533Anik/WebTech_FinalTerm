<?php
require __DIR__ . '/config/session.php';
redirect(isset($_SESSION['user_id']) ? 'Dashboard.php' : 'Login.php');
