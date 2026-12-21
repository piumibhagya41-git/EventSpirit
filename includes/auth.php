
<?php

// Enable strict session mode
ini_set("session.use_strict_mode", "1");

// Configure secure session cookies
$isSecure = (
    isset($_SERVER["HTTPS"]) &&
    $_SERVER["HTTPS"] !== "off"
);

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "domain" => "",
    "secure" => $isSecure,
    "httponly" => true,
    "samesite" => "Lax"
]);

// Start user session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout: 30 minutes
if (
    isset($_SESSION["LAST_ACTIVITY"]) &&
    (time() - $_SESSION["LAST_ACTIVITY"] > 1800)
) {

    session_unset();
    session_destroy();

    session_start();

    // Generate a new session ID after timeout
    session_regenerate_id(true);
}

// Update last activity time
$_SESSION["LAST_ACTIVITY"] = time();

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Check whether user is logged in
function isLoggedIn() {
    return isset($_SESSION["user_id"]);
}

// Check whether the logged-in user is a student
function isStudent() {
    return isset($_SESSION["role"]) &&
           $_SESSION["role"] === "student";
}

// Check whether the logged-in user is an administrator
function isAdmin() {
    return isset($_SESSION["role"]) &&
           $_SESSION["role"] === "admin";
}

// Destroy current user session
function destroyUserSession() {

    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// Check whether the logged-in account is active
function isAccountActive() {

    global $pdo;

    try {

        // Load database connection if it is not already loaded
        if (!isset($pdo)) {
            require_once __DIR__ . "/db.php";
        }

        $stmt = $pdo->prepare(
            "SELECT status
             FROM users
             WHERE user_id = :user_id
             LIMIT 1"
        );

        $stmt->execute([
            ":user_id" => $_SESSION["user_id"]
        ]);

        $user = $stmt->fetch();

        return $user && $user["status"] === "active";

    } catch (PDOException $e) {

        error_log("Account status check error: " . $e->getMessage());

        // Do not allow access if account status cannot be verified
        return false;
    }
}

// Require student login
function requireStudent() {

    if (!isLoggedIn() || !isStudent()) {
        header("Location: /EventSpirit/login.php");
        exit;
    }

    // Check account status on every protected request
    if (!isAccountActive()) {

        destroyUserSession();

        header("Location: /EventSpirit/login.php");
        exit;
    }
}

// Require administrator login
function requireAdmin() {

    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit;
    }

    if (!isAdmin()) {
        header("Location: ../index.php");
        exit;
    }

    // Check account status on every protected request
    if (!isAccountActive()) {

        destroyUserSession();

        header("Location: ../login.php");
        exit;
    }
}

// Verify CSRF token
function verifyCsrfToken($token) {

    return isset($_SESSION["csrf_token"]) &&
           is_string($token) &&
           hash_equals($_SESSION["csrf_token"], $token);
}
