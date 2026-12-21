
<?php

require_once "includes/db.php";
require_once "includes/auth.php";

$errors = [];
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form data
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    // CSRF validation
    if (!verifyCsrfToken($csrfToken)) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    // Email validation
    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Password validation
    if ($password === "") {
        $errors[] = "Password is required.";
    }

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "SELECT user_id, name, email, password_hash, role, status
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([
                ":email" => $email
            ]);

            $user = $stmt->fetch();

            if (
                $user &&
                password_verify($password, $user["password_hash"])
            ) {

                // Check account status
                if ($user["status"] !== "active") {

                    $errors[] = "Your account is inactive. Please contact the administrator.";

                } elseif (
                    $user["role"] !== "admin" &&
                    $user["role"] !== "student"
                ) {

                    $errors[] = "Invalid account role.";

                } else {

                    // Regenerate session ID
                    session_regenerate_id(true);

                    // Store user information
                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["name"] = $user["name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    // Redirect according to role
                    if ($user["role"] === "admin") {

                        header("Location: admin/dashboard.php");
                        exit;

                    } else {

                        header("Location: student/dashboard.php");
                        exit;

                    }
                }

            } else {

                $errors[] = "Invalid email or password.";

            }

        } catch (PDOException $e) {

            error_log("Login error: " . $e->getMessage());

            $errors[] = "Something went wrong. Please try again later.";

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
                        EventSpirit Login
                    </h2>

                    <!-- Server-side errors -->
                    <?php if (!empty($errors)): ?>

                        <div class="alert alert-danger">

                            <?php foreach ($errors as $error): ?>

                                <p class="mb-1">
                                    <?php
                                    echo htmlspecialchars(
                                        $error,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>
                                </p>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <!-- Login Form -->
                    <form
                        method="POST"
                        action="login.php"
                        id="loginForm"
                        novalidate
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php
                            echo htmlspecialchars(
                                $_SESSION["csrf_token"],
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>"
                        >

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
                                value="<?php
                                echo htmlspecialchars(
                                    $email,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>"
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
                                required
                                aria-describedby="passwordError"
                            >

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
                            Login
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">

                        Don't have an account?

                        <a href="register.php">
                            Register here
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
const loginForm = document.getElementById("loginForm");

const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");

// Email validation
function validateEmail() {

    const email = emailInput.value.trim();

    const emailPattern =
        /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    let error = "";

    if (email === "") {
        error = "Email address is required.";
    } else if (!emailPattern.test(email)) {
        error = "Please enter a valid email address.";
    }

    return showLoginError(emailInput, "emailError", error);
}

// Password validation
function validatePassword() {

    const password = passwordInput.value;

    let error = "";

    if (password === "") {
        error = "Password is required.";
    }

    return showLoginError(passwordInput, "passwordError", error);
}

// Display validation messages
function showLoginError(input, errorId, message) {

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
emailInput.addEventListener("input", validateEmail);
passwordInput.addEventListener("input", validatePassword);

// Validate before form submission
loginForm.addEventListener("submit", function(event) {

    const emailValid = validateEmail();
    const passwordValid = validatePassword();

    if (!emailValid || !passwordValid) {

        event.preventDefault();

        if (!emailValid) {
            emailInput.focus();
        } else {
            passwordInput.focus();
        }
    }

});

</script>

</body>
</html>
