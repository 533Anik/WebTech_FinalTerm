
<?php
session_start();

require_once __DIR__ . "/config/db.php";

$message = "";
$errors = [];

$login_id = $_COOKIE["remember_user"] ?? "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $login_id = trim($_POST["login_id"] ?? "");
    $password = $_POST["password"] ?? "";
    $remember = isset($_POST["remember"]);

    // 1. Validate Email or Student ID
    if ($login_id === "") {
        $errors["login_id"] = "Email or Student ID is required.";
    } elseif (
        !preg_match("/^[0-9]{2}-[0-9]{5}-[0-9]$/", $login_id) &&
        !filter_var($login_id, FILTER_VALIDATE_EMAIL)
    ) {
        $errors["login_id"] = "Enter a valid Email or Student ID.";
    }

    // 2. Validate Password
    if ($password === "") {
        $errors["password"] = "Password is required.";
    }

    // 3. Check database when there are no validation errors
    if (empty($errors)) {

        $sql = "SELECT id, fullname, studentid, email, usertype, password
                FROM users
                WHERE studentid = ? OR email = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $login_id, $login_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user["password"])) {

                // Create a new session ID
                session_regenerate_id(true);

                // Store user information in session
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["fullname"] = $user["fullname"];
                $_SESSION["studentid"] = $user["studentid"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["usertype"] = $user["usertype"];

                // Remember user using a cookie
                if ($remember) {

                    setcookie("remember_user", $login_id, [
                        "expires" => time() + (30 * 24 * 60 * 60),
                        "path" => "/Project_G2/",
                        "httponly" => true,
                        "samesite" => "Lax"
                    ]);

                } else {

                    setcookie("remember_user", "", [
                        "expires" => time() - 3600,
                        "path" => "/Project_G2/",
                        "httponly" => true,
                        "samesite" => "Lax"
                    ]);
                }

                $stmt->close();
                $conn->close();

                // Go to dashboard
                header("Location: Dashboard.html");
                exit();

            } else {
                $message = "Incorrect password.";
            }

        } else {
            $message = "Account not found. Please register first.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Lost and Found - Login</title>

    <link rel="stylesheet" href="Login.css">
</head>

<body>

    <header>
        <h1>Campus Lost & Found Platform</h1>

        <nav>
            <a href="Registration.php">Home</a>
            <a href="#">Lost</a>
            <a href="#">Found</a>
            <a href="#">Collect</a>
        </nav>
    </header>

    <main class="login-main">

        <div class="login-card">

            <h2>Login to Your Account</h2>

            <p class="description">
                Welcome back! Login to find your lost items.
            </p>

            <?php if ($message !== ""): ?>
                <p id="result" style="color:red;">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form id="loginForm" method="POST"
                  action="Login.php" novalidate>

                <label for="email">Email / Student ID</label>

                <input
                    type="text"
                    id="email"
                    name="login_id"
                    placeholder="Enter your email or ID"
                    value="<?php echo htmlspecialchars($login_id); ?>"
                >

                <span class="error">
                    <?php echo htmlspecialchars($errors["login_id"] ?? ""); ?>
                </span>


                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                >

                <span class="error">
                    <?php echo htmlspecialchars($errors["password"] ?? ""); ?>
                </span>

                <p class="forgot-link">
                    <a href="#">Forgot Password?</a>
                </p>

                <label>
                    <input type="checkbox" name="remember"
                        style="display:inline; width:auto;">
                    Remember Me
                </label>

                <button type="submit">Login</button>

            </form>

            <p class="account-link">
                Don't have an account?
                <a href="Registration.php">Register</a>
            </p>

        </div>

    </main>

</body>
</html>
