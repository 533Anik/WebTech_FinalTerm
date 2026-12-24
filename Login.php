<?php
require __DIR__ . '/config/account.php';
if (isset($_SESSION['user_id'])) {
    redirect('Dashboard.php');
}

$login = is_string($_COOKIE['remember_user'] ?? null) ? $_COOKIE['remember_user'] : '';
$remember = $login !== '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim(post('login_id'));
    $password = post('password');
    $remember = isset($_POST['remember']);

    if (!validId($login) && !filter_var($login, FILTER_VALIDATE_EMAIL)) {
        $errors['login_id'] = 'Enter your email or an ID like 23-12345-1.';
    }
    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }

    if (!$errors) {
        require __DIR__ . '/config/db.php';
        try {
            $account = query('SELECT id, password FROM users WHERE studentid = ? OR email = ?',
                          [$login, $login])->fetch_assoc();
        } catch (mysqli_sql_exception $error) {
            databaseError($error);
        }

        if (!$account || strlen($password) > 72 || !password_verify($password, $account['password'])) {
            $errors['general'] = 'The email, ID or password is incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION = ['user_id' => $account['id']];
            setcookie('remember_user', $remember ? $login : '', [
                'expires' => $remember ? time() + 30 * 86400 : 1
            ] + $cookie);
        }
    }
    finishForm($errors, 'Login successful.', 'Dashboard.php');
}
$title = 'Log in';
require __DIR__ . '/config/header.php';
?>
<main class="account">
    <section>
        <h1>Welcome back</h1>
        <p>Log in to Campus Lost &amp; Found.</p>
        <?php flashMessage(); ?>
        <form id="loginForm" method="post" action="Login.php" class="account-form">
            <?php csrfField(); ?>
            <?php fieldError('general'); ?>
            <label>Email or student ID
                <input name="login_id" id="email" value="<?= escape($login) ?>" placeholder="23-12345-1"
                       autocomplete="username" required maxlength="120" aria-describedby="login_id-error">
                <?php fieldError('login_id'); ?>
            </label>
            <label>Password
                <input type="password" name="password" id="password" autocomplete="current-password"
                       required aria-describedby="password-error">
                <?php fieldError('password'); ?>
            </label>
            <label class="remember">
                <input type="checkbox" name="remember" <?= $remember ? 'checked' : '' ?>>
                Remember my email or ID for 30 days
            </label>
            <button type="submit">Log in</button>
        </form>
        <p class="switch">New here? <a href="Registration.php">Create an account</a></p>
    </section>
</main>
</body>
</html>
