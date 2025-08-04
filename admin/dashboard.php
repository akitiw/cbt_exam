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

// Get statistics
$stats = [
    'students' => 0,
    'exams' => 0,
    'questions' => 0,
    'active_exams' => 0
];

// Count students
$query = "SELECT COUNT(*) as total FROM students";
$stmt = $db->query($query);
$stats['students'] = $stmt->fetchColumn();

// Count exams
$query = "SELECT COUNT(*) as total FROM exams";
$stmt = $db->query($query);
$stats['exams'] = $stmt->fetchColumn();

// Count questions
$query = "SELECT COUNT(*) as total FROM questions";
$stmt = $db->query($query);
$stats['questions'] = $stmt->fetchColumn();

// Count active exams
$query = "SELECT COUNT(*) as total FROM exams WHERE is_active = 1";
$stmt = $db->query($query);
$stats['active_exams'] = $stmt->fetchColumn();

// Get recent activity
$query = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5";
$recent_activity = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Generate CSRF token for forms
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CBT Exam System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
                    <li class="active"><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="students.php">Manage Students</a></li>
                    <li><a href="exams.php">Manage Exams</a></li>
                    <li><a href="questions.php">Manage Questions</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="settings.php">Settings</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <h1>Dashboard</h1>
                <div class="user-info">
                    Welcome, <?php echo $_SESSION['admin_username']; ?>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Students</h3>
                    <p><?php echo $stats['students']; ?></p>
                    <a href="students.php" class="stat-link">View All</a>
                </div>
                <div class="stat-card">
                    <h3>Exams</h3>
                    <p><?php echo $stats['exams']; ?></p>
                    <a href="exams.php" class="stat-link">View All</a>
                </div>
                <div class="stat-card">
                    <h3>Questions</h3>
                    <p><?php echo $stats['questions']; ?></p>
                    <a href="questions.php" class="stat-link">View All</a>
                </div>
                <div class="stat-card">
                    <h3>Active Exams</h3>
                    <p><?php echo $stats['active_exams']; ?></p>
                    <a href="exams.php" class="stat-link">Manage</a>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="students.php?action=add" class="btn">Add Student</a>
                    <a href="exams.php?action=add" class="btn">Create Exam</a>
                    <a href="questions.php?action=add" class="btn">Add Question</a>
                    <a href="import.php" class="btn">Bulk Import</a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity">
                <h2>Recent Activity</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activity as $activity): ?>
                        <tr>
                            <td><?php echo date('M j, g:i a', strtotime($activity['created_at'])); ?></td>
                            <td><?php echo $activity['action']; ?></td>
                            <td><?php echo $activity['details']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>