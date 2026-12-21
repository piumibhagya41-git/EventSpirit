
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only logged-in students
requireStudent();

$errors = [];
$success = "";

// Get logged-in student ID
$studentId = $_SESSION["user_id"];

// Get current student details
try {

    $stmt = $pdo->prepare(
        "SELECT user_id, name, email, password_hash
         FROM users
         WHERE user_id = :user_id
         AND role = 'student'
         LIMIT 1"
    );

    $stmt->execute([
        ":user_id" => $studentId
    ]);

    $student = $stmt->fetch();

    if (!$student) {
        http_response_code(404);
        exit("Student account not found.");
    }

} catch (PDOException $e) {

    error_log("Profile fetch error: " . $e->getMessage());

    exit("Something went wrong. Please try again later.");
}

// Default form values
$name = $student["name"];
$email = $student["email"];

$currentPassword = "";
$newPassword = "";
$confirmPassword = "";

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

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
    } elseif (strlen($email) > 255) {
        $errors[] = "Email address is too long.";
    }

    // Check whether password change is requested
    $passwordChangeRequested = (
        $currentPassword !== "" ||
        $newPassword !== "" ||
        $confirmPassword !== ""
    );

    if ($passwordChangeRequested) {

        if ($currentPassword === "") {
            $errors[] = "Current password is required to change your password.";
        }

        if ($newPassword === "") {
            $errors[] = "New password is required.";
        } elseif (
            strlen($newPassword) < 8 ||
            !preg_match('/[A-Za-z]/', $newPassword) ||
            !preg_match('/[0-9]/', $newPassword)
        ) {
            $errors[] = "New password must contain at least 8 characters, one letter and one number.";
        }

        if ($confirmPassword === "") {
            $errors[] = "Please confirm your new password.";
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = "New password and confirmation do not match.";
        }

        if (
            $currentPassword !== "" &&
            !password_verify($currentPassword, $student["password_hash"])
        ) {
            $errors[] = "Current password is incorrect.";
        }
    }

    // Check duplicate email
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = :email
                 AND user_id != :user_id
                 LIMIT 1"
            );

            $stmt->execute([
                ":email" => $email,
                ":user_id" => $studentId
            ]);

            if ($stmt->fetch()) {
                $errors[] = "This email address is already registered.";
            }

        } catch (PDOException $e) {

            error_log("Profile email check error: " . $e->getMessage());

            $errors[] = "Something went wrong. Please try again later.";
        }
    }

    // Update profile
    if (empty($errors)) {

        try {

            if ($passwordChangeRequested) {

                $newPasswordHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET name = :name,
                         email = :email,
                         password_hash = :password_hash
                     WHERE user_id = :user_id
                     AND role = 'student'"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":password_hash" => $newPasswordHash,
                    ":user_id" => $studentId
                ]);

            } else {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET name = :name,
                         email = :email
                     WHERE user_id = :user_id
                     AND role = 'student'"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":user_id" => $studentId
                ]);
            }

            // Update session information
            $_SESSION["name"] = $name;
            $_SESSION["email"] = $email;

            $success = "Your profile has been updated successfully.";

            // Clear password fields
            $currentPassword = "";
            $newPassword = "";
            $confirmPassword = "";

            // Refresh student details
            $student["name"] = $name;
            $student["email"] = $email;

            if ($passwordChangeRequested) {
                $student["password_hash"] = $newPasswordHash;
            }

        } catch (PDOException $e) {

            error_log("Profile update error: " . $e->getMessage());

            $errors[] = "Unable to update your profile. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">

        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                EventSpirit
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#studentNavbar"
                aria-controls="studentNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="studentNavbar">

                <ul class="navbar-nav ms-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            Browse Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="mybookings.php">
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            My Profile
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link text-warning" href="../logout.php">
                            Logout
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>

    <!-- Profile Content -->
    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-lg-7">

                <div class="card shadow-sm border-0">

                    <div class="card-body p-4 p-md-5">

                        <h2 class="fw-bold mb-2">
                            My Profile
                        </h2>

                        <p class="text-muted mb-4">
                            View and update your personal information.
                        </p>

                        <!-- Success Message -->
                        <?php if ($success !== ""): ?>

                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success, ENT_QUOTES, "UTF-8"); ?>
                            </div>

                        <?php endif; ?>

                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>

                            <div class="alert alert-danger">

                                <?php foreach ($errors as $error): ?>

                                    <p class="mb-1">
                                        <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                                    </p>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <form method="POST" action="profile.php" id="profileForm" novalidate>

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                            >

                            <h5 class="fw-bold mb-3">
                                Personal Information
                            </h5>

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
                                    value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>"
                                    maxlength="100"
                                    required
                                >

                                <div class="invalid-feedback" id="nameError"></div>

                            </div>

                            <!-- Email -->
                            <div class="mb-4">

                                <label for="email" class="form-label">
                                    Email Address
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                                    maxlength="255"
                                    required
                                >

                                <div class="invalid-feedback" id="emailError"></div>

                            </div>

                            <hr>

                            <h5 class="fw-bold mb-2">
                                Change Password
                            </h5>

                            <p class="text-muted small">
                                Leave these fields empty if you do not want to change your password.
                            </p>

                            <!-- Current Password -->
                            <div class="mb-3">

                                <label for="current_password" class="form-label">
                                    Current Password
                                </label>

                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="form-control"
                                    autocomplete="current-password"
                                >

                                <div class="invalid-feedback" id="currentPasswordError"></div>

                            </div>

                            <!-- New Password -->
                            <div class="mb-3">

                                <label for="new_password" class="form-label">
                                    New Password
                                </label>

                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="form-control"
                                    autocomplete="new-password"
                                >

                                <div class="invalid-feedback" id="newPasswordError"></div>

                            </div>

                            <!-- Confirm Password -->
                            <div class="mb-4">

                                <label for="confirm_password" class="form-label">
                                    Confirm New Password
                                </label>

                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    class="form-control"
                                    autocomplete="new-password"
                                >

                                <div class="invalid-feedback" id="confirmPasswordError"></div>

                            </div>

                            <button
                                type="submit"
                                class="btn btn-primary w-100"
                            >
                                Update Profile
                            </button>

                        </form>

                        <div class="text-center mt-4">

                            <a href="dashboard.php" class="text-decoration-none">
                                Back to Dashboard
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <!-- JavaScript Form Validation -->
    <script>

        const profileForm = document.getElementById("profileForm");

        const nameInput = document.getElementById("name");
        const emailInput = document.getElementById("email");

        const currentPasswordInput = document.getElementById("current_password");
        const newPasswordInput = document.getElementById("new_password");
        const confirmPasswordInput = document.getElementById("confirm_password");

        // Display field error
        function showError(input, errorId, message) {

            input.classList.add("is-invalid");
            input.classList.remove("is-valid");

            document.getElementById(errorId).textContent = message;
        }

        // Display field success
        function showSuccess(input, errorId) {

            input.classList.remove("is-invalid");
            input.classList.add("is-valid");

            document.getElementById(errorId).textContent = "";
        }

        // Clear field validation
        function clearValidation(input, errorId) {

            input.classList.remove("is-invalid");
            input.classList.remove("is-valid");

            document.getElementById(errorId).textContent = "";
        }

        // Validate name
        function validateName() {

            const name = nameInput.value.trim();

            if (name === "") {

                showError(nameInput, "nameError", "Name is required.");
                return false;

            }

            if (name.length > 100) {

                showError(nameInput, "nameError", "Name must not exceed 100 characters.");
                return false;

            }

            showSuccess(nameInput, "nameError");
            return true;
        }

        // Validate email
        function validateEmail() {

            const email = emailInput.value.trim();

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (email === "") {

                showError(emailInput, "emailError", "Email is required.");
                return false;

            }

            if (!emailPattern.test(email)) {

                showError(emailInput, "emailError", "Please enter a valid email address.");
                return false;

            }

            if (email.length > 255) {

                showError(emailInput, "emailError", "Email address is too long.");
                return false;

            }

            showSuccess(emailInput, "emailError");
            return true;
        }

        // Validate password fields
        function validatePasswords() {

            const currentPassword = currentPasswordInput.value;
            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;

            const passwordChangeRequested = (
                currentPassword !== "" ||
                newPassword !== "" ||
                confirmPassword !== ""
            );

            let valid = true;

            // No password change requested
            if (!passwordChangeRequested) {

                clearValidation(currentPasswordInput, "currentPasswordError");
                clearValidation(newPasswordInput, "newPasswordError");
                clearValidation(confirmPasswordInput, "confirmPasswordError");

                return true;
            }

            // Current password validation
            if (currentPassword === "") {

                showError(
                    currentPasswordInput,
                    "currentPasswordError",
                    "Current password is required."
                );

                valid = false;

            } else {

                showSuccess(currentPasswordInput, "currentPasswordError");

            }

            // New password validation
            if (newPassword === "") {

                showError(
                    newPasswordInput,
                    "newPasswordError",
                    "New password is required."
                );

                valid = false;

            } else if (
                newPassword.length < 8 ||
                !/[A-Za-z]/.test(newPassword) ||
                !/[0-9]/.test(newPassword)
            ) {

                showError(
                    newPasswordInput,
                    "newPasswordError",
                    "Password must contain at least 8 characters, one letter and one number."
                );

                valid = false;

            } else {

                showSuccess(newPasswordInput, "newPasswordError");

            }

            // Confirm password validation
            if (confirmPassword === "") {

                showError(
                    confirmPasswordInput,
                    "confirmPasswordError",
                    "Please confirm your new password."
                );

                valid = false;

            } else if (newPassword !== confirmPassword) {

                showError(
                    confirmPasswordInput,
                    "confirmPasswordError",
                    "Passwords do not match."
                );

                valid = false;

            } else {

                showSuccess(confirmPasswordInput, "confirmPasswordError");

            }

            return valid;
        }

        // Form submission validation
        profileForm.addEventListener("submit", function(event) {

            const nameValid = validateName();
            const emailValid = validateEmail();
            const passwordsValid = validatePasswords();

            if (!nameValid || !emailValid || !passwordsValid) {

                event.preventDefault();

            }

        });

        // Validate fields when user changes values
        nameInput.addEventListener("input", validateName);
        emailInput.addEventListener("input", validateEmail);

        currentPasswordInput.addEventListener("input", validatePasswords);
        newPasswordInput.addEventListener("input", validatePasswords);
        confirmPasswordInput.addEventListener("input", validatePasswords);

    </script>

</body>
</html>
