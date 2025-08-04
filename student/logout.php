<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isStudentLoggedIn()) {
    // Log the logout action
    logAction('Student logout', "Student {$_SESSION['student_number']} logged out");
    
    // Unset all session variables
    unset($_SESSION['student_id']);
    unset($_SESSION['student_number']);
    unset($_SESSION['student_name']);
}

// Redirect to student login
redirect('login.php');
?>