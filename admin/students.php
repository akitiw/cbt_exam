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

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        switch ($action) {
            case 'add':
                // Add new student
                $student_id = sanitizeInput($_POST['student_id']);
                $full_name = sanitizeInput($_POST['full_name']);
                $course = sanitizeInput($_POST['course']);
                $level = sanitizeInput($_POST['level']);

                try {
                    $query = "INSERT INTO students (student_id, full_name, course, level) 
                              VALUES (:student_id, :full_name, :course, :level)";
                    $stmt = $db->prepare($query);
                    $stmt->execute([
                        ':student_id' => $student_id,
                        ':full_name' => $full_name,
                        ':course' => $course,
                        ':level' => $level
                    ]);
                    
                    $message = 'Student added successfully!';
                    logAction('Add student', "Added student {$student_id}");
                } catch (PDOException $e) {
                    $error = 'Error adding student: ' . $e->getMessage();
                }
                break;
                
            case 'edit':
                // Edit existing student
                $id = sanitizeInput($_POST['id']);
                $student_id = sanitizeInput($_POST['student_id']);
                $full_name = sanitizeInput($_POST['full_name']);
                $course = sanitizeInput($_POST['course']);
                $level = sanitizeInput($_POST['level']);

                try {
                    $query = "UPDATE students SET 
                              student_id = :student_id, 
                              full_name = :full_name, 
                              course = :course, 
                              level = :level 
                              WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([
                        ':id' => $id,
                        ':student_id' => $student_id,
                        ':full_name' => $full_name,
                        ':course' => $course,
                        ':level' => $level
                    ]);
                    
                    $message = 'Student updated successfully!';
                    logAction('Edit student', "Updated student {$student_id}");
                } catch (PDOException $e) {
                    $error = 'Error updating student: ' . $e->getMessage();
                }
                break;
                
            case 'delete':
                // Delete student
                $id = sanitizeInput($_POST['id']);
                
                try {
                    // First get student ID for logging
                    $query = "SELECT student_id FROM students WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':id' => $id]);
                    $student = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Delete student
                    $query = "DELETE FROM students WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':id' => $id]);
                    
                    $message = 'Student deleted successfully!';
                    logAction('Delete student', "Deleted student {$student['student_id']}");
                } catch (PDOException $e) {
                    $error = 'Error deleting student: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Get list of students
$query = "SELECT * FROM students ORDER BY student_id";
$students = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - CBT Exam System</title>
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li class="active"><a href="students.php">Manage Students</a></li>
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
                <h1>Manage Students</h1>
                <div class="user-info">
                    Welcome, <?php echo $_SESSION['admin_username']; ?>
                </div>
            </header>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add Student Form -->
            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="form-container">
                    <h2><?php echo $action === 'add' ? 'Add New Student' : 'Edit Student'; ?></h2>
                    
                    <form method="POST" action="students.php?action=<?php echo $action; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <?php if ($action === 'edit'): ?>
                            <?php 
                            $id = isset($_GET['id']) ? $_GET['id'] : 0;
                            $query = "SELECT * FROM students WHERE id = :id";
                            $stmt = $db->prepare($query);
                            $stmt->execute([':id' => $id]);
                            $student = $stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="student_id">Student ID Number</label>
                            <input type="text" id="student_id" name="student_id" required 
                                   value="<?php echo isset($student) ? $student['student_id'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" required 
                                   value="<?php echo isset($student) ? $student['full_name'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="course">Course</label>
                            <input type="text" id="course" name="course" required 
                                   value="<?php echo isset($student) ? $student['course'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="level">Level</label>
                            <input type="text" id="level" name="level" required 
                                   value="<?php echo isset($student) ? $student['level'] : ''; ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="students.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            <?php else: ?>
                <!-- Students List -->
                <div class="action-buttons">
                    <a href="students.php?action=add" class="btn btn-primary">Add Student</a>
                    <a href="import.php?type=student" class="btn btn-secondary">Bulk Import</a>
                    <a href="export_template.php?type=student" class="btn">Download Template</a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Full Name</th>
                            <th>Course</th>
                            <th>Level</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td><?php echo htmlspecialchars($student['level']); ?></td>
                            <td>
                                <a href="students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm">Edit</a>
                                <form action="students.php?action=delete" method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?');">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>