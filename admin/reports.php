<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if not logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Generate CSRF token for forms
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - CBT Exam System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .report-options {
            margin: 30px 0;
        }
        .report-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .report-card h3 {
            margin-top: 0;
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <div class="logo">
                <h2>CBT Admin</h2>
            </div>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="students.php">Manage Students</a></li>
                    <li><a href="exams.php">Manage Exams</a></li>
                    <li><a href="questions.php">Manage Questions</a></li>
                    <li class="active"><a href="reports.php">Reports</a></li>
                    <li><a href="settings.php">Settings</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <h1>Reports</h1>
                <div class="user-info">
                    Welcome, <?php echo $_SESSION['admin_username']; ?>
                </div>
            </header>

            <div class="report-options">
                <div class="report-card">
                    <h3>Exam Results</h3>
                    <p>View and analyze exam results</p>
                    <a href="results.php" class="btn">View Exam Results</a>
                </div>

                <div class="report-card">
                    <h3>Student Results</h3>
                    <p>View individual student performance</p>
                    <a href="student_result.php" class="btn">View Individual Student Result</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>