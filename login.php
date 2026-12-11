
<?php

require_once "includes/db.php";
require_once "includes/auth.php";

// Store validation errors
$errors = [];

// Store success message
$success = "";

// Check whether the login form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get login details
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate email
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    // Check login credentials if there are no validation errors
    if (empty($errors)) {

        // Find user by email
        $stmt = $pdo->prepare(
            "SELECT user_id, name, email, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute([
            ":email" => $email
        ]);

        // Get user details
        $user = $stmt->fetch();

        // Verify password
        if ($user && password_verify($password, $user["password_hash"])) {

            // Renew session ID for security
            session_regenerate_id(true);

            // Store user details in session
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            // Redirect users according to their roles
if ($user["role"] === "admin") {

    header("Location: admin/dashboard.php");
    exit;

} elseif ($user["role"] === "student") {

    header("Location: student/dashboard.php");
    exit;

}

        } else {

            // Invalid login details
            $errors[] = "Invalid email or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - EventSpirit</title>
</head>

<body>

    <h2>EventSpirit Login</h2>

    <!-- Display success message -->
    <?php if (!empty($success)): ?>
        <p style="color: green;">
            <?php echo htmlspecialchars($success); ?>
        </p>
    <?php endif; ?>

    <!-- Display validation errors -->
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Login Form -->
    <form method="POST" action="login.php">

        <label>Email Address:</label><br>
        <input
            type="email"
            name="email"
            required
        >
        <br><br>

        <label>Password:</label><br>
        <input
            type="password"
            name="password"
            required
        >
        <br><br>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</body>

</html>
