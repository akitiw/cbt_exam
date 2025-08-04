<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect based on user type
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: admin/dashboard.php");
    exit;
} elseif (isset($_SESSION['student_id'])) {
    header("Location: student/dashboard.php");
    exit;
}

// Show login selection page
include 'views/login_selector.php';
?>