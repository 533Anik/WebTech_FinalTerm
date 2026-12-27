
<?php

// ==========================================
// 1. SESSION AND DATABASE CONNECTION
// ==========================================

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';


// Remember Me cookie
$loginIdForPage = (
    is_string($_COOKIE['remember_user'] ?? null)
) ? $_COOKIE['remember_user'] : '';


// ==========================================
// 2. PROCESS AJAX LOGIN REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    header('Content-Type: application/json; charset=UTF-8');

    $loginId = trim($_POST['login_id'] ?? '');

    $password = $_POST['password'] ?? '';

    $remember = isset($_POST['remember']);

    $errors = [];


    // ======================================
    // 3. VALIDATE EMAIL OR STUDENT ID
    // ======================================

    if ($loginId === '') {

        $errors['login_id'] =
            'Email or Student ID is required.';

    } elseif (

        !preg_match(
            '/^[0-9]{2}-[0-9]{5}-[0-9]$/',
            $loginId
        )

        && !filter_var(
            $loginId,
            FILTER_VALIDATE_EMAIL
        )

    ) {

        $errors['login_id'] =
            'Enter a valid Email or Student ID.';

    }


    // ======================================
    // 4. VALIDATE PASSWORD
    // ======================================

    if ($password === '') {

        $errors['password'] =
            'Password is required.';

    } elseif (strlen($password) > 72) {

        $errors['password'] =
            'Password is too long.';

    }


    // ======================================
    // 5. CHECK DATABASE
    // ======================================

    if (empty($errors)) {

        try {

            $sql = "
                SELECT
                    id,
                    fullname,
                    studentid,
                    email,
                    usertype,
                    password

                FROM users

                WHERE studentid = ?
                   OR email = ?

                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception(
                    'Database query preparation failed.'
                );
            }

            $stmt->bind_param(
                'ss',
                $loginId,
                $loginId
            );

            $stmt->execute();

            $result = $stmt->get_result();

            $user = $result->fetch_assoc();

            $stmt->close();


            // ==================================
            // 6. VERIFY PASSWORD
            // ==================================

            if (
                $user &&
                password_verify(
                    $password,
                    $user['password']
                )
            ) {


                // Regenerate session ID
                session_regenerate_id(true);


                // ==================================
                // 7. STORE USER INFORMATION
                // ==================================

                $_SESSION['user_id'] =
                    (int)$user['id'];

                $_SESSION['fullname'] =
                    $user['fullname'];

                $_SESSION['studentid'] =
                    $user['studentid'];

                $_SESSION['email'] =
                    $user['email'];

                $_SESSION['usertype'] =
                    $user['usertype'];


                // ==================================
                // 8. REMEMBER ME COOKIE
                // ==================================

                $scriptDir = str_replace(
                    '\\',
                    '/',
                    dirname($_SERVER['SCRIPT_NAME'] ?? '/')
                );

                $cookiePath = (
                    $scriptDir === '/' ||
                    $scriptDir === '.'
                ) ? '/' : rtrim($scriptDir, '/') . '/';

                $isHttps = (
                    !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off'
                );

                setcookie(
                    'remember_user',
                    $remember ? $loginId : '',
                    [
                        'expires' => $remember
                            ? time() + (30 * 24 * 60 * 60)
                            : time() - 3600,

                        'path' => $cookiePath,

                        'secure' => $isHttps,

                        'httponly' => true,

                        'samesite' => 'Lax'
                    ]
                );


                // ==================================
                // 9. SUCCESS RESPONSE
                // ==================================

                echo json_encode([

                    'success' => true,

                    'message' => 'Login successful!',

                    'redirect' => 'Dashboard.php'

                ]);

                exit();

            } else {

                $errors['login_id'] =
                    'Email/Student ID or password is incorrect.';

            }

        } catch (Throwable $e) {

            error_log(
                'Login error: ' . $e->getMessage()
            );

            http_response_code(500);

            echo json_encode([

                'success' => false,

                'message' =>
                    'A server or database error occurred. Please try again.',

                'errors' => []

            ]);

            exit();

        }

    }


    // ======================================
    // 10. RETURN VALIDATION ERRORS
    // ======================================

    http_response_code(422);

    echo json_encode([

        'success' => false,

        'message' =>
            'Please correct the login information.',

        'errors' => $errors

    ]);

    exit();

}


// ==========================================
// 11. CHECK EXISTING SESSION
// ==========================================

if (!empty($_SESSION['user_id'])) {

    header('Location: Dashboard.php');

    exit();

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Login - Campus Lost &amp; Found Platform
    </title>

    <link rel="stylesheet" href="Login.css">

</head>

<body>

    <header>

        <h1>Campus Lost &amp; Found Platform</h1>

    </header>


    <main class="login-main">

        <div class="login-card">

            <h2>Login to Your Account</h2>

            <p class="description">
                Welcome back! Login to find your lost items.
            </p>


            <!-- AJAX RESULT MESSAGE -->

            <p id="result"
               hidden
               aria-live="polite">
            </p>


            <!-- LOGIN FORM -->

            <form
                id="loginForm"
                method="POST"
                action="Login.php"
                novalidate>


                <!-- EMAIL OR STUDENT ID -->

                <label for="email">
                    Email / Student ID
                </label>

                <input
                    type="text"
                    id="email"
                    name="login_id"
                    placeholder="Enter your email or ID"
                    value="<?php
                        echo htmlspecialchars(
                            $loginIdForPage,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                    ?>"
                >

                <span
                    class="error"
                    id="loginIdError">
                </span>


                <!-- PASSWORD -->

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                >

                <span
                    class="error"
                    id="passwordError">
                </span>


                <!-- FORGOT PASSWORD -->

                <div class="forgot-link">

                    <a href="#">
                        Forgot Password?
                    </a>

                </div>


                <!-- REMEMBER ME -->

                <label>

                    <input
                        type="checkbox"
                        name="remember"
                        style="width:auto;display:inline;padding:0;margin:0 6px 0 0;"
                    >

                    Remember Me

                </label>


                <!-- LOGIN BUTTON -->

                <button type="submit">
                    Login
                </button>


            </form>


            <!-- REGISTER LINK -->

            <div class="account-link">

                <p>

                    Don't have an account?

                    <a href="Registration.php">
                        Register
                    </a>

                </p>

            </div>

        </div>

    </main>


    <!-- AJAX JAVASCRIPT -->

    <script src="Login.js"></script>

</body>

</html>
