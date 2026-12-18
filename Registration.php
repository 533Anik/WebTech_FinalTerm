
<?php
require_once __DIR__ . "/config/db.php";

$message = "";
$errors = [];
$fullname = "";
$studentid = "";
$email = "";
$phone = "";
$usertype = "";

// Check whether the form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form values
    $fullname = trim($_POST["fullname"] ?? "");
    $studentid = trim($_POST["studentid"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $usertype = trim($_POST["usertype"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Generate AIUB email
    $email = $studentid . "@student.aiub.edu";

    // 1. Full Name Validation
    if ($fullname === "") {
        $errors["fullname"] = "Full name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $fullname)) {
        $errors["fullname"] = "Name can contain only letters and spaces.";
    } elseif (strlen($fullname) < 3 || strlen($fullname) > 100) {
        $errors["fullname"] = "Name must be between 3 and 100 characters.";
    }

    // 2. Student ID Validation
    if ($studentid === "") {
        $errors["studentid"] = "Student ID is required.";
    } elseif (!preg_match("/^[0-9]{2}-[0-9]{5}-[0-9]$/", $studentid)) {
        $errors["studentid"] = "Enter a valid Student ID (23-53637-3).";
    }

    // 3. Email Validation
    if ($studentid !== "" &&
        !preg_match("/^[0-9]{2}-[0-9]{5}-[0-9]$/", $studentid)) {
        $errors["email"] = "Valid Student ID is required for AIUB email.";
    }

    // 4. Phone Number Validation
    if ($phone === "") {
        $errors["phone"] = "Phone number is required.";
    } elseif (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
        $errors["phone"] = "Enter a valid Bangladeshi phone number.";
    }

    // 5. User Type Validation
    $allowed_types = ["Student", "Faculty", "Staff", "Admin"];

    if ($usertype === "") {
        $errors["usertype"] = "Please select a user type.";
    } elseif (!in_array($usertype, $allowed_types, true)) {
        $errors["usertype"] = "Invalid user type selected.";
    }

    // 6. Password Validation
    if ($password === "") {
        $errors["password"] = "Password is required.";
    } elseif (
        strlen($password) < 8 ||
        !preg_match("/[A-Z]/", $password) ||
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[0-9]/", $password) ||
        !preg_match("/[^a-zA-Z0-9]/", $password)
    ) {
        $errors["password"] = "Password must contain 8 characters, uppercase, lowercase, number and special character.";
    }

    // 7. Confirm Password Validation
    if ($confirm_password === "") {
        $errors["confirm_password"] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors["confirm_password"] = "Passwords do not match.";
    }

    // Check duplicate Student ID and Email
    if (empty($errors)) {

        $sql = "SELECT id FROM users WHERE studentid = ? OR email = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $studentid, $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors["studentid"] = "This Student ID or email is already registered.";
        }

        $stmt->close();
    }

    // Insert data if there are no errors
    if (empty($errors)) {

        // Securely hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users
                (fullname, studentid, email, phone, usertype, password)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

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

            // Clear form values after successful registration
            $fullname = "";
            $studentid = "";
            $email = "";
            $phone = "";
            $usertype = "";
        } else {
            $message = "Registration failed. Please try again.";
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

            <?php if ($message !== ""): ?>
                <p id="result">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form id="registrationForm" method="POST"
                  action="Registration.php" novalidate>

                <label for="fullname">Full Name</label>

                <input type="text" id="fullname" name="fullname"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($fullname); ?>">

                <span class="error">
                    <?php echo htmlspecialchars($errors["fullname"] ?? ""); ?>
                </span>


                <label for="studentid">Student ID</label>

                <input type="text" id="studentid" name="studentid"
                    placeholder="e.g. 23-53637-3"
                    value="<?php echo htmlspecialchars($studentid); ?>">

                <span class="error">
                    <?php echo htmlspecialchars($errors["studentid"] ?? ""); ?>
                </span>


                <label for="email">AIUB Email</label>

                <input type="email" id="email" name="email"
                    placeholder="Student ID@student.aiub.edu"
                    value="<?php echo htmlspecialchars($email); ?>" readonly>

                <span class="error">
                    <?php echo htmlspecialchars($errors["email"] ?? ""); ?>
                </span>


                <label for="phone">Phone Number</label>

                <input type="text" id="phone" name="phone"
                    placeholder="01XXXXXXXXX"
                    value="<?php echo htmlspecialchars($phone); ?>">

                <span class="error">
                    <?php echo htmlspecialchars($errors["phone"] ?? ""); ?>
                </span>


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

                <span class="error">
                    <?php echo htmlspecialchars($errors["usertype"] ?? ""); ?>
                </span>


                <label for="password">Password</label>

                <input type="password" id="password" name="password"
                    placeholder="Enter your password">

                <span class="error">
                    <?php echo htmlspecialchars($errors["password"] ?? ""); ?>
                </span>


                <label for="confirm-password">Confirm Password</label>

                <input type="password" id="confirm-password"
                    name="confirm_password"
                    placeholder="Confirm your password">

                <span class="error">
                    <?php echo htmlspecialchars($errors["confirm_password"] ?? ""); ?>
                </span>


                <button type="submit">Create Account</button>

            </form>

            <p class="account-link">
                Already have an account?
                <a href="Login.php">Login</a>
            </p>

        </div>

    </main>

    <script>
        // Automatically generate AIUB email from Student ID
        const studentInput = document.getElementById("studentid");
        const emailInput = document.getElementById("email");

        studentInput.addEventListener("input", function () {
            if (this.value.trim() !== "") {
                emailInput.value = this.value.trim() + "@student.aiub.edu";
            } else {
                emailInput.value = "";
            }
        });
    </script>

</body>
</html>
