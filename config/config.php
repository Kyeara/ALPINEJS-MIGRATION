<?php
session_start();

define('BASE_URL', 'http://localhost/POS-main/');

define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');

if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isSuperAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'super_admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin() && !isSuperAdmin()) {
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit();
    }
}

function requireSuperAdmin() {
    requireLogin();
    if (!isSuperAdmin()) {
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit();
    }
}

function logout() {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}
?>

