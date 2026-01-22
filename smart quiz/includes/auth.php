<?php
/**
 * Authentication Helper Functions
 */

session_start();

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * Check if student is logged in
 */
function isStudentLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Require admin login, redirect if not logged in
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ../index.php');
        exit;
    }
}

/**
 * Require student login, redirect if not logged in
 */
function requireStudentLogin() {
    if (!isStudentLoggedIn()) {
        header('Location: ../index.php');
        exit;
    }
}

/**
 * Redirect if already logged in
 */
function redirectIfLoggedIn() {
    if (isAdminLoggedIn()) {
        header('Location: admin/dashboard.php');
        exit;
    }
    if (isStudentLoggedIn()) {
        header('Location: student/dashboard.php');
        exit;
    }
}
