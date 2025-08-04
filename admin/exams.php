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
            case 'edit':
                // Add/edit exam

                $id = $action === 'edit' ? sanitizeInput($_POST['id']) : null;
                $custom_id = $action === 'add' ? trim($_POST['custom_id'] ?? '') : null;
                $title = sanitizeInput($_POST['title']);
                $description = sanitizeInput($_POST['description']);
                $instructions = sanitizeInput($_POST['instructions']);
                $duration_minutes = (int)sanitizeInput($_POST['duration_minutes']);
                $pass_mark = isset($_POST['pass_mark']) ? (int)sanitizeInput($_POST['pass_mark']) : null;
                $negative_marking = isset($_POST['negative_marking']) ? 1 : 0;
                $is_active = isset($_POST['is_active']) ? 1 : 0;

                try {
                    if ($action === 'add') {
                        // Validate custom Exam ID
                        if (empty($custom_id)) {
                            throw new Exception('Exam ID is required.');
                        }
                        // Check uniqueness
                        $check = $db->prepare('SELECT id FROM exams WHERE id = :id');
                        $check->execute([':id' => $custom_id]);
                        if ($check->fetch()) {
                            throw new Exception('Exam ID already exists. Please choose a different ID.');
                        }
                        $query = "INSERT INTO exams (id, title, description, instructions, duration_minutes, pass_mark, negative_marking, is_active) 
                                  VALUES (:id, :title, :description, :instructions, :duration, :pass_mark, :negative_marking, :is_active)";
                    } else {
                        $query = "UPDATE exams SET 
                                  title = :title, 
                                  description = :description, 
                                  instructions = :instructions, 
                                  duration_minutes = :duration, 
                                  pass_mark = :pass_mark, 
                                  negative_marking = :negative_marking, 
                                  is_active = :is_active 
                                  WHERE id = :id";
                    }
                    $stmt = $db->prepare($query);
                    $params = [
                        ':title' => $title,
                        ':description' => $description,
                        ':instructions' => $instructions,
                        ':duration' => $duration_minutes,
                        ':pass_mark' => $pass_mark,
                        ':negative_marking' => $negative_marking,
                        ':is_active' => $is_active
                    ];
                    if ($action === 'add') {
                        $params[':id'] = $custom_id;
                    } else {
                        $params[':id'] = $id;
                    }
                    $stmt->execute($params);
                    $message = 'Exam ' . ($action === 'add' ? 'added' : 'updated') . ' successfully!';
                    logAction($action . ' exam', "Exam '{$title}' " . ($action === 'add' ? 'created' : 'updated'));
                } catch (Exception $e) {
                    $error = 'Error ' . ($action === 'add' ? 'adding' : 'updating') . ' exam: ' . $e->getMessage();
                }
                break;
                
            case 'toggle_status':
                // Toggle exam active status
                $id = sanitizeInput($_POST['id']);
                $status = (int)sanitizeInput($_POST['status']);
                
                try {
                    // Get exam title for logging
                    $query = "SELECT title FROM exams WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':id' => $id]);
                    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Update status
                    $query = "UPDATE exams SET is_active = :status WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':id' => $id, ':status' => $status]);
                    
                    $message = 'Exam status updated successfully!';
                    logAction('Toggle exam status', "Exam '{$exam['title']}' status set to " . ($status ? 'active' : 'inactive'));
                } catch (PDOException $e) {
                    $error = 'Error updating exam status: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Get list of exams with question counts
$query = "SELECT e.*, COUNT(q.id) as question_count 
          FROM exams e 
          LEFT JOIN questions q ON e.id = q.exam_id 
          GROUP BY e.id 
          ORDER BY e.title";
$exams = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<style>
.answered {
    background-color: green !important;
    color: white !important;
}
</style>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exams - CBT Exam System</title>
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
                    <li><a href="students.php">Manage Students</a></li>
                    <li class="active"><a href="exams.php">Manage Exams</a></li>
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
                <h1>Manage Exams</h1>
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

            <!-- Add/Edit Exam Form -->
            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="form-container">
                    <h2><?php echo $action === 'add' ? 'Create New Exam' : 'Edit Exam'; ?></h2>
                    
                    <form method="POST" action="exams.php?action=<?php echo $action; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        

                        <?php if ($action === 'add'): ?>
                        <div class="form-group">
                            <label for="custom_id">Exam ID <span style="color:red">*</span></label>
                            <input type="text" id="custom_id" name="custom_id" required pattern="[A-Za-z0-9_-]+" title="Alphanumeric, dash or underscore only" value="<?php echo isset($_POST['custom_id']) ? htmlspecialchars($_POST['custom_id']) : ''; ?>">
                            <small>Choose a unique Exam ID (letters, numbers, dash, underscore).</small>
                        </div>
                        <?php endif; ?>
                        <?php if ($action === 'edit'): ?>
                            <?php
                            $id = isset($_GET['id']) ? $_GET['id'] : 0;
                            $query = "SELECT * FROM exams WHERE id = :id";
                            $stmt = $db->prepare($query);
                            $stmt->execute([':id' => $id]);
                            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if (!$exam) {
                                $error = "Exam not found!";
                                redirect("exams.php");
                            }
                            ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($exam['id']); ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="title">Exam Title</label>
                            <input type="text" id="title" name="title" required 
                                   value="<?php echo isset($exam['title']) ? htmlspecialchars($exam['title']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3"><?php echo isset($exam['description']) ? htmlspecialchars($exam['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="instructions">Instructions</label>
                            <textarea id="instructions" name="instructions" rows="5"><?php echo isset($exam) ? $exam['instructions'] : ''; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="duration_minutes">Duration (minutes)</label>
                                <input type="number" id="duration_minutes" name="duration_minutes" min="1" required 
                                       value="<?php echo isset($exam) ? $exam['duration_minutes'] : '60'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="pass_mark">Pass Mark (%)</label>
                                <input type="number" id="pass_mark" name="pass_mark" min="0" max="100" 
                                       value="<?php echo isset($exam['pass_mark']) ? htmlspecialchars($exam['pass_mark']) : '50'; ?>">
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="negative_marking" name="negative_marking" 
                                   <?php echo (isset($exam) && $exam['negative_marking']) ? 'checked' : ''; ?>>
                            <label for="negative_marking">Enable Negative Marking</label>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="is_active" name="is_active" 
                                   <?php echo (isset($exam) && $exam['is_active']) ? 'checked' : ''; ?>>
                            <label for="is_active">Active (visible to students)</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="exams.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            <?php else: ?>
                <!-- Exams List -->
                <div class="action-buttons">
                    <a href="exams.php?action=add" class="btn btn-primary">Create Exam</a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Exam ID</th>
                            <th>Title</th>
                            <th>Questions</th>
                            <th>Duration</th>
                            <th>Pass Mark</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exams as $exam): ?>
                        <tr>
                            <td><?php echo $exam['id']; ?></td>
                            <td><?php echo htmlspecialchars($exam['title']); ?></td>
                            <td><?php echo $exam['question_count']; ?></td>
                            <td><?php echo $exam['duration_minutes']; ?> mins</td>
                            <td><?php echo $exam['pass_mark'] ? $exam['pass_mark'] . '%' : 'N/A'; ?></td>
                            <td>
                                <?php if ($exam['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="questions.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm">Questions</a>
                                <a href="exams.php?action=edit&id=<?php echo $exam['id']; ?>" class="btn btn-sm">Edit</a>
                                <form action="exams.php?action=toggle_status" method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="id" value="<?php echo $exam['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $exam['is_active'] ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $exam['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                        <?php echo $exam['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type=radio]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            const questionId = this.getAttribute('data-question');
            const navButton = document.getElementById('nav-' + questionId);
            if (navButton) {
                navButton.classList.add('answered');
            }
        });
    });
});
</script>

</body>
</html>