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

$exam_id = 0;
if (isset($_POST['exam_id'])) {
    $exam_id = is_numeric($_POST['exam_id']) ? $_POST['exam_id'] : $_POST['exam_id'];
} elseif (isset($_GET['exam_id'])) {
    $exam_id = is_numeric($_GET['exam_id']) ? $_GET['exam_id'] : $_GET['exam_id'];
}

// Validate exam ID
if ($exam_id <= 0) {
    $_SESSION['error'] = 'Invalid exam specified.';
    redirect('dashboard.php');
}

// Check if student is already taking this exam
$query = "SELECT id, started_at, is_submitted 
          FROM student_exam_attempts 
          WHERE student_id = :student_id AND exam_id = :exam_id
          ORDER BY id DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([
    ':student_id' => $_SESSION['student_id'],
    ':exam_id' => $exam_id
]);
$attempt = $stmt->fetch(PDO::FETCH_ASSOC);

// If no existing attempt or previous attempt was submitted, create new attempt
if (!$attempt || $attempt['is_submitted']) {
    $query = "INSERT INTO student_exam_attempts 
              (student_id, exam_id, started_at) 
              VALUES 
              (:student_id, :exam_id, NOW())";
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':student_id' => $_SESSION['student_id'],
        ':exam_id' => $exam_id
    ]);
    
    $attempt_id = $db->lastInsertId();
    
    // Log the exam start
    logAction('Start exam', "Started exam ID {$exam_id}");
} else {
    $attempt_id = $attempt['id'];
    
    // Check if exam is already submitted
    if ($attempt['is_submitted']) {
        $_SESSION['error'] = 'You have already submitted this exam.';
        redirect('dashboard.php');
    }
}

// Get exam details
$query = "SELECT e.*, 
          TIMESTAMPDIFF(MINUTE, sea.started_at, NOW()) as elapsed_minutes
          FROM exams e
          LEFT JOIN student_exam_attempts sea ON e.id = sea.exam_id AND sea.id = :attempt_id
          WHERE e.id = :exam_id";
$stmt = $db->prepare($query);
$stmt->execute([
    ':attempt_id' => $attempt_id,
    ':exam_id' => $exam_id
]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    $_SESSION['error'] = 'Exam not found.';
    redirect('dashboard.php');
}

// Get questions for this exam
$hasQuestionOrder = false;
try {
    $result = $db->query("SHOW COLUMNS FROM questions LIKE 'question_order'");
    if ($result && $result->rowCount() > 0) {
        $hasQuestionOrder = true;
    }
} catch (Exception $e) {}

$orderBy = $hasQuestionOrder ? 'question_order, id' : 'id';
$query = "SELECT * FROM questions WHERE exam_id = :exam_id ORDER BY $orderBy";
$stmt = $db->prepare($query);
$stmt->execute([':exam_id' => $exam_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if student_answers table exists, create if not
try {
    $db->query("SELECT 1 FROM student_answers LIMIT 1");
} catch (PDOException $e) {
    // Table doesn't exist, create it
    $createTable = "CREATE TABLE IF NOT EXISTS student_answers (
        id int(11) NOT NULL AUTO_INCREMENT,
        attempt_id int(11) NOT NULL,
        question_id int(11) NOT NULL,
        answer varchar(255) NOT NULL,
        answered_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY attempt_question (attempt_id, question_id),
        KEY question_id (question_id),
        CONSTRAINT student_answers_ibfk_1 FOREIGN KEY (attempt_id)
            REFERENCES student_exam_attempts (id) ON DELETE CASCADE,
        CONSTRAINT student_answers_ibfk_2 FOREIGN KEY (question_id)
            REFERENCES questions (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $db->exec($createTable);
}

// Get student's previous answers (only non-empty ones)
$query = "SELECT question_id, answer FROM student_answers
          WHERE attempt_id = :attempt_id AND answer != ''";
$stmt = $db->prepare($query);
$stmt->execute([':attempt_id' => $attempt_id]);
$answers = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Calculate remaining time for template
$remaining_time = $exam['duration_minutes'] * 60 - ($exam['elapsed_minutes'] ?? 0) * 60;

// Include the shared exam template
include 'take_exam_template.php';