<?php
// auth.php - Authentication Functions
session_start();

/**
 * Require user to be logged in
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Require admin access
 */
function requireAdmin() {
    requireLogin();
    
    if (!isAdmin()) {
        http_response_code(403);
        die('
            <!DOCTYPE html>
            <html>
            <head>
                <title>Access Denied</title>
                <link rel="stylesheet" href="style.css">
            </head>
            <body class="auth-page">
                <div class="container">
                    <h1 style="color: #c33;">🚫 Access Denied</h1>
                    <p style="text-align: center; margin: 20px 0;">Admin privileges required.</p>
                    <a href="index.php" class="btn">Go to Dashboard</a>
                </div>
            </body>
            </html>
        ');
    }
}

/**
 * Get current username
 */
function getUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get current user role
 */
function getRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}
?>