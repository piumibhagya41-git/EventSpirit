
<?php

require_once "includes/db.php";
require_once "includes/auth.php";

// Store validation errors
$errors = [];

// Store success message
$success = "";

// Check whether the registration form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get student details from the form
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate student name
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    // Validate email
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Check whether the email already exists
    if (
        !empty($email) &&
        filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $stmt = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = :email LIMIT 1"
        );

        $stmt->execute([
            ":email" => $email
        ]);

        if ($stmt->fetch()) {
            $errors[] = "This email address is already registered.";
        }
    }

    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    } elseif (
        !preg_match("/[A-Za-z]/", $password) ||
        !preg_match("/[0-9]/", $password)
    ) {
        $errors[] = "Password must contain at least one letter and one number.";
    }

    // Register student if there are no validation errors
if (empty($errors)) {

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert student details into database
    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role)
         VALUES (:name, :email, :password_hash, :role)"
    );

    $stmt->execute([
        ":name" => $name,
        ":email" => $email,
        ":password_hash" => $hashedPassword,
        ":role" => "student"
    ]);


        // Registration success message
        $success = "Registration successful! You can now log in.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - EventSpirit</title>
</head>
<body>

    <h2>Student Registration</h2>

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

    <!-- Registration form -->
    <form method="POST" action="register.php">

        <label>Full Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email Address:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password"
               minlength="8" required><br><br>

        <button type="submit">Register</button>

    </form>

</body>
</html>
