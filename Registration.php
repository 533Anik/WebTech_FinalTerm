
<?php
require_once __DIR__ . "/config/db.php";

$message = "";
$errors = [];

$fullname = "";
$studentid = "";
$email = "";
$phone = "";
$usertype = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullname = trim($_POST["fullname"] ?? "");
    $studentid = trim($_POST["studentid"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $usertype = trim($_POST["usertype"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    $email = $studentid . "@student.aiub.edu";

    // Full name validation
    if ($fullname === "") {
        $errors["fullname"] = "Full name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $fullname)) {
        $errors["fullname"] = "Only letters and spaces are allowed.";
    } elseif (strlen($fullname) < 3 || strlen($fullname) > 100) {
        $errors["fullname"] = "Name must be between 3 and 100 characters.";
    }

    // Student ID validation
    if ($studentid === "") {
        $errors["studentid"] = "Student ID is required.";
    } elseif (!preg_match("/^[0-9]{2}-[0-9]{5}-[0-9]$/", $studentid)) {
        $errors["studentid"] = "Enter a valid Student ID.";
    }

    // Phone validation
    if ($phone === "") {
        $errors["phone"] = "Phone number is required.";
    } elseif (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
        $errors["phone"] = "Enter a valid Bangladeshi phone number.";
    }

    // User type validation
    $allowed_types = ["Student", "Faculty", "Staff", "Admin"];

    if (!in_array($usertype, $allowed_types, true)) {
        $errors["usertype"] = "Please select a valid user type.";
    }

    // Password validation
    if ($password === "") {
        $errors["password"] = "Password is required.";
    } elseif (
        strlen($password) < 8 ||
        !preg_match("/[A-Z]/", $password) ||
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[0-9]/", $password) ||
        !preg_match("/[^a-zA-Z0-9]/", $password)
    ) {
        $errors["password"] =
            "Password needs 8 characters, uppercase, lowercase, number and special character.";
    }

    // Confirm password
    if ($confirm_password === "") {
        $errors["confirm_password"] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors["confirm_password"] = "Passwords do not match.";
    }

    // Check duplicate account
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE studentid = ? OR email = ?"
        );

        if (!$stmt) {
            $errors["general"] = "Database error.";
        } else {
            $stmt->bind_param("ss", $studentid, $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $errors["studentid"] =
                    "Student ID or email is already registered.";
            }

            $stmt->close();
        }
    }

    // Insert account
    if (empty($errors)) {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users
            (fullname, studentid, email, phone, usertype, password)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            $errors["general"] = "Database error.";
        } else {

            $stmt->bind_param(
                "ssssss",
                $fullname,
                $studentid,
                $email,
                $phone,
                $usertype,
                $hashed_password
            );

            if ($stmt->execute()) {
                $message = "Account created successfully! You can now log in.";
            } else {
                $errors["general"] = "Registration failed. Please try again.";
            }

            $stmt->close();
        }
    }

    // Return JSON response
    header("Content-Type: application/json; charset=UTF-8");

    if (!empty($errors)) {
        http_response_code(422);

        echo json_encode([
            "success" => false,
            "message" => "Please correct the errors.",
            "errors" => $errors
        ]);
    } else {
        echo json_encode([
            "success" => true,
            "message" => $message,
            "errors" => []
        ]);
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Lost and Found - Registration</title>

    <link rel="stylesheet" href="Registration.css">
</head>

<body>

    <header>
        <h1>Campus Lost & Found Platform</h1>

        <nav>
            <a href="Registration.php">Home</a>
            <a href="Report.html">Lost</a>
            <a href="Found.html">Found</a>
            <a href="Found.html">Collect</a>
        </nav>
    </header>

    <main>

        <div class="registration-card">

            <h2>Create Your Account</h2>

            <p class="description">
                Join the platform to list lost items or find what you've missed.
            </p>

           <p id="result" hidden></p>

            <form id="registrationForm" method="POST"
                  action="Registration.php" novalidate>

                <label for="fullname">Full Name</label>

                <input type="text" id="fullname" name="fullname"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($fullname); ?>">

                <span class="error" id="fullnameError"></span>


                <label for="studentid">Student ID</label>

                <input type="text" id="studentid" name="studentid"
                    placeholder="e.g. 23-53637-3"
                    value="<?php echo htmlspecialchars($studentid); ?>">

               <span class="error" id="studentidError"></span>


                <label for="email">AIUB Email</label>

                <input type="email" id="email" name="email"
                    placeholder="Student ID@student.aiub.edu"
                    value="<?php echo htmlspecialchars($email); ?>" readonly>

                <span class="error" id="emailError"></span>


                <label for="phone">Phone Number</label>

                <input type="text" id="phone" name="phone"
                    placeholder="01XXXXXXXXX"
                    value="<?php echo htmlspecialchars($phone); ?>">

                <span class="error" id="phoneError"></span>


                <label for="usertype">User Type</label>

                <select id="usertype" name="usertype">

                    <option value="">Select User Type</option>

                    <option value="Student"
                        <?php if ($usertype === "Student") echo "selected"; ?>>
                        Student
                    </option>

                    <option value="Faculty"
                        <?php if ($usertype === "Faculty") echo "selected"; ?>>
                        Faculty
                    </option>

                    <option value="Staff"
                        <?php if ($usertype === "Staff") echo "selected"; ?>>
                        Staff
                    </option>

                    <option value="Admin"
                        <?php if ($usertype === "Admin") echo "selected"; ?>>
                        Admin
                    </option>

                </select>

                <span class="error" id="usertypeError"></span>


                <label for="password">Password</label>

                <input type="password" id="password" name="password"
                    placeholder="Enter your password">

                <span class="error" id="passwordError"></span>


                <label for="confirm-password">Confirm Password</label>

                <input type="password" id="confirm-password"
                    name="confirm_password"
                    placeholder="Confirm your password">

                <span class="error" id="confirmError"></span>


                <button type="submit">Create Account</button>

            </form>

            <p class="account-link">
                Already have an account?
                <a href="Login.php">Login</a>
            </p>

        </div>

    </main>

    <script src="Registration.js"></script>
</body>
</html>

</body>
</html>
