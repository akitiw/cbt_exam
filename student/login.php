<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (isStudentLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$database = new Database();
$db = $database->getConnection();

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $student_id = sanitizeInput($_POST['student_id']);

        // Check if student exists
        $query = "SELECT id, student_id, full_name FROM students WHERE student_id = :student_id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set session variables
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_number'] = $student['student_id'];
            $_SESSION['student_name'] = $student['full_name'];
            
            // Log the login (no last_login update since column doesn't exist)
            logAction('Student login', "Student {$student['student_id']} logged in");
            
            // Redirect to dashboard
            redirect('dashboard.php');
        } else {
            $error = 'Invalid student ID. Please check your ID and try again.';
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - CBT Exam System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <!-- Placeholder for institution logo -->
            <div style="width: 100px; height: 100px; background-color: #eee; margin: 0 auto;"></div>
        </div>
        <h1>Student Login</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group">
                <label for="student_id">Student ID Number</label>
                <input type="text" id="student_id" name="student_id" required class="form-control" placeholder="Enter your student ID">
            </div>
            
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
    </div>
</body>
</html>