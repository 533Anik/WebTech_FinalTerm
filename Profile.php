<?php
require __DIR__ . '/Dashboard_login.php';
require __DIR__ . '/config/account.php';

$name = $user['fullname'];
$phone = $user['phone'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(post('fullname'));
    $phone = trim(post('phone'));
    $errors = profileErrors($name, $phone);
    $current = post('current');
    $password = post('password');
    $confirm = post('confirm_password');
    $changePassword = $current !== '' || $password !== '' || $confirm !== '';

    try {
        if ($changePassword) {
            $hash = query('SELECT password FROM users WHERE id = ?', [$user['id']])->fetch_row()[0];
            if (!password_verify($current, $hash)) {
                $errors['current'] = 'Current password is incorrect.';
            }
            $errors += passwordErrors($password, $confirm);
        }

        if (!$errors) {
            if ($changePassword) {
                query('UPDATE users SET fullname = ?, phone = ?, password = ? WHERE id = ?',
                      [$name, $phone, password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                session_regenerate_id(true);
            } else {
                query('UPDATE users SET fullname = ?, phone = ? WHERE id = ?', [$name, $phone, $user['id']]);
            }
        }
    } catch (mysqli_sql_exception $error) {
        databaseError($error);
    }
    finishForm($errors, 'Profile updated.', 'Profile.php');
}

$title = 'Profile';
require __DIR__ . '/config/header.php';
?>
<main class="account">
    <section class="wide">
        <h1>Your profile</h1>
        <p><?= escape($user['usertype']) ?> · <?= escape($user['email']) ?></p>
        <?php flashMessage(); ?>
        <form method="post" action="Profile.php" class="account-form">
            <?php csrfField(); ?>
            <?php fieldError('general'); ?>
            <div class="pair">
                <label>Full name
                    <input name="fullname" required maxlength="100" autocomplete="name"
                           aria-describedby="fullname-error" value="<?= escape($name) ?>">
                    <?php fieldError('fullname'); ?>
                </label>
                <label>Phone number
                    <input name="phone" required type="tel" maxlength="11" autocomplete="tel"
                           aria-describedby="phone-error" value="<?= escape($phone) ?>">
                    <?php fieldError('phone'); ?>
                </label>
            </div>
            <h2>Change password <small>(optional)</small></h2>
            <label>Current password
                <input type="password" name="current" autocomplete="current-password" aria-describedby="current-error">
                <?php fieldError('current'); ?>
            </label>
            <?php require __DIR__ . '/config/password-fields.php'; ?>
            <button type="submit">Save changes</button>
        </form>
    </section>
</main>
</body>
</html>
