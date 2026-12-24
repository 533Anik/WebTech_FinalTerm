<?php
require __DIR__ . '/config/account.php';
if (isset($_SESSION['user_id'])) {
    redirect('Dashboard.php');
}

$roles = ['Student', 'Faculty', 'Staff'];
$name = trim(post('fullname'));
$id = trim(post('studentid'));
$phone = trim(post('phone'));
$role = post('usertype') ?: 'Student';
$email = $id === '' ? '' : $id . '@student.aiub.edu';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = post('password');
    $errors = profileErrors($name, $phone) + passwordErrors($password, post('confirm_password'));
    if (!validId($id)) {
        $errors['studentid'] = 'Use the format 23-12345-1.';
    }
    if (!in_array(post('usertype'), $roles, true)) {
        $errors['usertype'] = 'Choose a valid user type.';
    }

    if (!$errors) {
        require __DIR__ . '/config/db.php';
        try {
            query('INSERT INTO users (fullname, studentid, email, phone, usertype, password)
                   VALUES (?, ?, ?, ?, ?, ?)',
                  [$name, $id, $email, $phone, $role, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                databaseError($error);
            }
            $errors['studentid'] = 'That ID or email is already registered.';
        }
    }
    finishForm($errors, 'Account created. Log in with your student ID or email.', 'Login.php');
}
$title = 'Create an account';
require __DIR__ . '/config/header.php';
?>
<main class="account">
    <section class="wide">
        <h1>Create an account</h1>
        <p>Join the AIUB lost and found community.</p>
        <form id="registrationForm" method="post" action="Registration.php" class="account-form">
            <?php csrfField(); ?>
            <?php fieldError('general'); ?>
            <div class="pair">
                <label>Full name
                    <input id="fullname" name="fullname" value="<?= escape($name) ?>" autocomplete="name"
                           required minlength="3" maxlength="100" aria-describedby="fullname-error">
                    <?php fieldError('fullname'); ?>
                </label>
                <label>User type
                    <select id="usertype" name="usertype" aria-describedby="usertype-error">
                        <?php foreach ($roles as $option): ?>
                            <option <?= $role === $option ? 'selected' : '' ?>><?= $option ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php fieldError('usertype'); ?>
                </label>
            </div>
            <div class="pair">
                <label>Student ID
                    <input id="studentid" name="studentid" value="<?= escape($id) ?>" placeholder="23-12345-1"
                           required maxlength="10" autocomplete="username" aria-describedby="studentid-error">
                    <?php fieldError('studentid'); ?>
                </label>
                <label>Phone number
                    <input id="phone" type="tel" name="phone" value="<?= escape($phone) ?>" placeholder="01XXXXXXXXX"
                           required maxlength="11" autocomplete="tel" aria-describedby="phone-error">
                    <?php fieldError('phone'); ?>
                </label>
            </div>
            <label>AIUB email
                <input id="email" type="email" name="email" value="<?= escape($email) ?>"
                       placeholder="Generated from your student ID" readonly>
            </label>
            <?php require __DIR__ . '/config/password-fields.php'; ?>
            <button type="submit">Create account</button>
        </form>
        <p class="switch">Already have an account? <a href="Login.php">Log in</a></p>
    </section>
</main>
</body>
</html>
