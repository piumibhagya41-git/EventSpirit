
<?php

require_once "includes/db.php";
require_once "includes/auth.php";

$errors = [];
$success = "";

$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form data
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    // CSRF validation
    if (!verifyCsrfToken($csrfToken)) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    // Name validation
    if ($name === "") {
        $errors[] = "Name is required.";
    } elseif (strlen($name) > 100) {
        $errors[] = "Name must not exceed 100 characters.";
    }

    // Email validation
    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (strlen($email) > 150) {
        $errors[] = "Email address is too long.";
    }

    // Password validation
    if ($password === "") {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    } elseif (
        !preg_match("/[A-Za-z]/", $password) ||
        !preg_match("/[0-9]/", $password)
    ) {
        $errors[] = "Password must contain at least one letter and one number.";
    }

    // Register student
    if (empty($errors)) {

        try {

            // Check duplicate email
            $stmt = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([
                ":email" => $email
            ]);

            if ($stmt->fetch()) {

                $errors[] = "This email address is already registered.";

            } else {

                // Hash password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert student account
                $stmt = $pdo->prepare(
                    "INSERT INTO users
                     (name, email, password_hash, role)
                     VALUES
                     (:name, :email, :password_hash, :role)"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":password_hash" => $hashedPassword,
                    ":role" => "student"
                ]);

                $success = "Registration successful! You can now log in.";

                // Clear form fields after success
                $name = "";
                $email = "";
            }

        } catch (PDOException $e) {

            error_log("Registration error: " . $e->getMessage());

            if ($e->getCode() === "23000") {
                $errors[] = "This email address is already registered.";
            } else {
                $errors[] = "Something went wrong. Please try again later.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-6 col-lg-5">

            <div class="card shadow">

                <div class="card-body p-4">

                    <h2 class="text-center mb-4">
                        Student Registration
                    </h2>

                    <!-- Success message -->
                    <?php if (!empty($success)): ?>

                        <div class="alert alert-success">

                            <?php echo htmlspecialchars($success, ENT_QUOTES, "UTF-8"); ?>

                            <a href="login.php" class="alert-link">
                                Login here
                            </a>

                        </div>

                    <?php endif; ?>

                    <!-- Server-side error messages -->
                    <?php if (!empty($errors)): ?>

                        <div class="alert alert-danger">

                            <?php foreach ($errors as $error): ?>

                                <p class="mb-1">
                                    <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                                </p>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <!-- Registration form -->
                    <form
                        method="POST"
                        action="register.php"
                        id="registrationForm"
                        novalidate
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                        >

                        <!-- Full Name -->
                        <div class="mb-3">

                            <label for="name" class="form-label">
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control"
                                maxlength="100"
                                value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>"
                                required
                                aria-describedby="nameError"
                            >

                            <div
                                id="nameError"
                                class="invalid-feedback"
                                role="alert"
                            ></div>

                        </div>

                        <!-- Email -->
                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                maxlength="150"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                                required
                                aria-describedby="emailError"
                            >

                            <div
                                id="emailError"
                                class="invalid-feedback"
                                role="alert"
                            ></div>

                        </div>

                        <!-- Password -->
                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                minlength="8"
                                required
                                aria-describedby="passwordHelp passwordError"
                            >

                            <small id="passwordHelp" class="text-muted">
                                Minimum 8 characters, including letters and numbers.
                            </small>

                            <div
                                id="passwordError"
                                class="invalid-feedback"
                                role="alert"
                            ></div>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Register
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">

                        Already have an account?

                        <a href="login.php">
                            Login here
                        </a>

                    </p>

                    <p class="text-center mt-2">

                        <a href="index.php">
                            Back to Home
                        </a>

                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

// Get form elements
const registrationForm = document.getElementById("registrationForm");

const nameInput = document.getElementById("name");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");

// Validate Full Name
function validateName() {

    const name = nameInput.value.trim();
    let error = "";

    if (name === "") {
        error = "Full name is required.";
    } else if (name.length > 100) {
        error = "Name must not exceed 100 characters.";
    }

    return showFieldError(nameInput, "nameError", error);
}

// Validate Email
function validateEmail() {

    const email = emailInput.value.trim();

    const emailPattern =
        /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    let error = "";

    if (email === "") {
        error = "Email address is required.";
    } else if (!emailPattern.test(email)) {
        error = "Please enter a valid email address.";
    } else if (email.length > 150) {
        error = "Email address is too long.";
    }

    return showFieldError(emailInput, "emailError", error);
}

// Validate Password
function validatePassword() {

    const password = passwordInput.value;
    let error = "";

    if (password === "") {
        error = "Password is required.";
    } else if (password.length < 8) {
        error = "Password must contain at least 8 characters.";
    } else if (
        !/[A-Za-z]/.test(password) ||
        !/[0-9]/.test(password)
    ) {
        error = "Password must contain at least one letter and one number.";
    }

    return showFieldError(passwordInput, "passwordError", error);
}

// Display field validation messages
function showFieldError(input, errorId, message) {

    const errorElement = document.getElementById(errorId);

    if (message !== "") {

        input.classList.add("is-invalid");
        input.classList.remove("is-valid");

        input.setAttribute("aria-invalid", "true");

        errorElement.textContent = message;

        return false;

    } else {

        input.classList.remove("is-invalid");
        input.classList.add("is-valid");

        input.setAttribute("aria-invalid", "false");

        errorElement.textContent = "";

        return true;
    }
}

// Validate while typing
nameInput.addEventListener("input", validateName);
emailInput.addEventListener("input", validateEmail);
passwordInput.addEventListener("input", validatePassword);

// Validate before submitting
registrationForm.addEventListener("submit", function(event) {

    const nameValid = validateName();
    const emailValid = validateEmail();
    const passwordValid = validatePassword();

    if (!nameValid || !emailValid || !passwordValid) {

        event.preventDefault();

        if (!nameValid) {
            nameInput.focus();
        } else if (!emailValid) {
            emailInput.focus();
        } else {
            passwordInput.focus();
        }
    }

});

</script>

</body>
</html>
