
<?php
session_start();

require_once __DIR__ . "/config/db.php";

$login_id = $_COOKIE["remember_user"] ?? "";

// Process AJAX login request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    header("Content-Type: application/json; charset=UTF-8");

    $login_id = trim($_POST["login_id"] ?? "");
    $password = $_POST["password"] ?? "";
    $remember = isset($_POST["remember"]);

    $errors = [];

    // Validate login ID
    if ($login_id === "") {
        $errors["login_id"] = "Email or Student ID is required.";
    } elseif (
        !preg_match("/^[0-9]{2}-[0-9]{5}-[0-9]$/", $login_id) &&
        !filter_var($login_id, FILTER_VALIDATE_EMAIL)
    ) {
        $errors["login_id"] = "Enter a valid Email or Student ID.";
    }

    // Validate password
    if ($password === "") {
        $errors["password"] = "Password is required.";
    }

    if (empty($errors)) {

        $sql = "SELECT id, fullname, studentid, email, usertype, password
                FROM users
                WHERE studentid = ? OR email = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $errors["general"] = "Database error. Please try again.";

        } else {

            $stmt->bind_param("ss", $login_id, $login_id);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user["password"])) {

                    // Create a secure session
                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["fullname"] = $user["fullname"];
                    $_SESSION["studentid"] = $user["studentid"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["usertype"] = $user["usertype"];

                    // Remember Me cookie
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

                    echo json_encode([
                        "success" => true,
                        "message" => "Login successful!",
                        "redirect" => "Dashboard.html"
                    ]);

                    exit();

                } else {

                    $errors["password"] = "Incorrect password.";
                }

            } else {

                $errors["login_id"] =
                    "Account not found. Please register first.";
            }

            $stmt->close();
        }
    }

    // Return errors as JSON
    http_response_code(422);

    echo json_encode([
        "success" => false,
        "message" => "Login failed.",
        "errors" => $errors
    ]);

    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Campus Lost & Found Platform</title>

    <link rel="stylesheet" href="Login.css">
</head>

<body>

    <header>
        <h1>Campus Lost & Found Platform</h1>
    </header>

    <main class="login-main">

        <div class="login-card">

            <h2>Login to Your Account</h2>

            <p class="description">
                Welcome back! Login to find your lost items.
            </p>

            <!-- AJAX message -->
            <p id="result" hidden></p>

            <!-- Login Form -->
            <form id="loginForm"
                  method="POST"
                  action="Login.php"
                  novalidate>

                <label for="email">Email / Student ID</label>

                <input
                    type="text"
                    id="email"
                    name="login_id"
                    placeholder="Enter your email or ID"
                    value="<?php echo htmlspecialchars($login_id, ENT_QUOTES, 'UTF-8'); ?>"
                >

                <span class="error" id="loginIdError"></span>


                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                >

                <span class="error" id="passwordError"></span>


                <div class="forgot-link">
                    <a href="#">Forgot Password?</a>
                </div>


                <label>
                    <input
                        type="checkbox"
                        name="remember"
                        style="width:auto; display:inline; padding:0; margin:0 6px 0 0;"
                    >
                    Remember Me
                </label>

                <button type="submit">
                    Login
                </button>

            </form>

            <div class="account-link">
                <p>
                    Don't have an account?
                    <a href="Registration.php">Register</a>
                </p>
            </div>

        </div>

    </main>

    <script src="Login.js"></script>

</body>
</html>
