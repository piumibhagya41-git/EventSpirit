<?php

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
}

// Update last activity time
$_SESSION["LAST_ACTIVITY"] = time();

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

// Require student login
function requireStudent() {
    if (!isLoggedIn() || !isStudent()) {
        header("Location: ../login.php");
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
}