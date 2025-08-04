<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if not logged in
if (!isStudentLoggedIn()) {
    redirect('login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get exams assigned to the student
$studentQuery = $db->prepare('
    SELECT sea.exam_id
    FROM student_exam_assignments sea
    WHERE sea.student_id = :student_id
');
$studentQuery->execute([':student_id' => $_SESSION['student_id']]);
$studentExamRows = $studentQuery->fetchAll(PDO::FETCH_ASSOC);
$exams = [];

$exams = [];
foreach ($studentExamRows as $studentExamRow) {
    if (!empty($studentExamRow['exam_id'])) {
        $exam_id = $studentExamRow['exam_id'];
        
        $query = "SELECT e.id, e.title, e.description, e.duration_minutes,
                  IFNULL(sea.id, 0) as attempt_id,
                  IFNULL(sea.is_submitted, 0) as is_submitted,
                  IFNULL(sea.score, 0) as score
                  FROM exams e
                  LEFT JOIN student_exam_attempts sea ON e.id = sea.exam_id AND sea.student_id = :student_id
                  WHERE e.id = :exam_id AND e.is_active = 1
                  ORDER BY e.title";
        $stmt = $db->prepare($query);
        $stmt->execute([':student_id' => $_SESSION['student_id'], ':exam_id' => $exam_id]);
        $examData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($examData) {
            $exams[] = $examData;
        }
    }
}

// Generate CSRF token for forms
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CBT Exam System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .exam-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .exam-title {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--dark-color);
        }
        
        .exam-description {
            margin-bottom: 15px;
            color: #666;
        }
        
        .exam-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .exam-duration {
            color: var(--primary-color);
            font-weight: bold;
        }
        
        .exam-status {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .status-not-started {
            background-color: #f0f0f0;
            color: #666;
        }
        
        .status-in-progress {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .exam-score {
            font-weight: bold;
            margin-top: 10px;
        }
        
        .btn-start-exam {
            background-color: var(--secondary-color);
        }
        
        .btn-continue-exam {
            background-color: var(--warning-color);
        }
        
        .btn-view-results {
            background-color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="student-container">
        <!-- Header -->
        <header class="student-header">
            <h1>Student Dashboard</h1>
            <div class="student-info">
                <span>Welcome, <?php echo $_SESSION['student_name']; ?></span>
                <span>(ID: <?php echo $_SESSION['student_number']; ?>)</span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="student-main">
            <h2>Available Exams</h2>
            
            <?php if (empty($exams)): ?>
                <div class="alert alert-info">
                    No exams available at this time. Please check back later.
                </div>
            <?php else: ?>
                <?php foreach ($exams as $exam): ?>
                <div class="exam-card">
                    <h3 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h3>
                    <p class="exam-description"><?php echo htmlspecialchars($exam['description']); ?></p>
                    
                    <div class="exam-meta">
                        <span class="exam-duration">Duration: <?php echo $exam['duration_minutes']; ?> minutes</span>
                        
                        <?php if ($exam['attempt_id'] == 0): ?>
                            <span class="exam-status status-not-started">Not Started</span>
                        <?php elseif ($exam['is_submitted'] == 0): ?>
                            <span class="exam-status status-in-progress">In Progress</span>
                        <?php else: ?>
                            <span class="exam-status status-completed">Completed</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="exam-actions">
                        <?php if ($exam['attempt_id'] == 0): ?>
                            <form action="start_exam.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                <button type="submit" class="btn btn-start-exam">Start Exam</button>
                            </form>
                        <?php elseif ($exam['is_submitted'] == 0): ?>
                            <form action="continue_exam.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="attempt_id" value="<?php echo $exam['attempt_id']; ?>">
                                <button type="submit" class="btn btn-continue-exam">Continue Exam</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>