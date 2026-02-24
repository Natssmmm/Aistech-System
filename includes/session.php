<?php
// Session management for admin authentication
session_start();

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Redirect to login if not logged in
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        // For kitchen page, redirect to admin login
        if (strpos($_SERVER['REQUEST_URI'], '/kitchen/') !== false) {
            header("Location: ../admin/login.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
}

// Get current admin info
function getCurrentAdmin() {
    if (isAdminLoggedIn()) {
        return [
            'id' => $_SESSION['admin_id'],
            'name' => $_SESSION['admin_name'],
            'email' => $_SESSION['admin_email']
        ];
    }
    return null;
}

// Logout function
function logoutAdmin() {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
