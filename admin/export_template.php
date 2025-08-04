<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if not logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$type = isset($_GET['type']) ? $_GET['type'] : '';

if ($type === 'student') {
    // Student template
    $filename = 'student_upload_template.csv';
    $data = [
        ['ID Number', 'Full Name', 'Course', 'Level'],
        ['COE/2021/001', 'John Doe', 'Computer Science', '100'],
        ['COE/2021/002', 'Jane Smith', 'Mathematics', '200'],
        ['COE/2021/003', 'Bob Johnson', 'Physics', '300']
    ];
} elseif ($type === 'question') {
    // Question template with Exam ID
    $filename = 'question_upload_template.csv';
    $data = [
        ['Exam ID', 'Question', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Option', 'Question Type', 'Marks'],
        ['1', 'What is 2+2?', '3', '4', '5', '6', 'B', 'mcq', '1'],
        ['1', 'The sky is blue', 'True', 'False', '', '', 'A', 'true_false', '1'],
        ['1', 'The capital of France is ____', '', '', '', '', '', 'fill_blank', '1']
    ];
} else {
    die('Invalid template type specified.');
}

// Set headers for file download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Open output stream
$output = fopen('php://output', 'w');

// Write CSV data
foreach ($data as $row) {
    fputcsv($output, $row);
}

// Close stream
fclose($output);
exit;
?>