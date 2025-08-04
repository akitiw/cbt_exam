<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isAdminLoggedIn()) {
    // Log the logout action
    logAction('Admin logout', "Admin {$_SESSION['admin_username']} logged out");
    
    // Unset all session variables
    unset($_SESSION['admin_logged_in']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
}

// Redirect to admin login
redirect('login.php');
?>