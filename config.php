<?php
// config.php

$host = 'localhost';
$dbname = 'coffee_shop';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Start session with separate names for staff and admin
function startStaffSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('STAFF_SESSION');
        session_start();
    }
}

function startAdminSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ADMIN_SESSION');
        session_start();
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Authentication check functions
function checkStaffAuth() {
    startStaffSession();
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'staff') {
        header('Location: login.php');
        exit();
    }
}

function checkAdminAuth() {
    startAdminSession();
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: login.php');
        exit();
    }
}
?>