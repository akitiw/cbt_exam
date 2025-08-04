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

// Validate attempt_id
$attempt_id = 0;
if (isset($_POST['attempt_id'])) {
    $attempt_id = (int)$_POST['attempt_id'];
} elseif (isset($_GET['attempt_id'])) {
    $attempt_id = (int)$_GET['attempt_id'];
}

if ($attempt_id <= 0) {
    $_SESSION['error'] = 'Invalid exam attempt';
    redirect('dashboard.php');
}

// Verify attempt belongs to student
$query = "SELECT sea.id, sea.exam_id, sea.started_at, 
          TIMESTAMPDIFF(MINUTE, sea.started_at, NOW()) as elapsed_minutes,
          e.duration_minutes
          FROM student_exam_attempts sea
          JOIN exams e ON sea.exam_id = e.id
          WHERE sea.id = :attempt_id AND sea.student_id = :student_id
          AND sea.is_submitted = 0";

$stmt = $db->prepare($query);
$stmt->execute([
    ':attempt_id' => $attempt_id,
    ':student_id' => $_SESSION['student_id']
]);

$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    $_SESSION['error'] = 'Exam attempt not found or already submitted';
    redirect('dashboard.php');
}

// Check if exam time has expired
$remaining_time = $exam['duration_minutes'] * 60 - $exam['elapsed_minutes'] * 60;
if ($remaining_time <= 0) {
    // Auto-submit if time expired
    $query = "UPDATE student_exam_attempts 
              SET is_submitted = 1, submitted_at = NOW()
              WHERE id = :attempt_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':attempt_id' => $attempt_id]);
    
    $_SESSION['error'] = 'Exam time has expired';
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
$query = "SELECT * FROM questions 
          WHERE exam_id = :exam_id 
          ORDER BY $orderBy";
$stmt = $db->prepare($query);
$stmt->execute([':exam_id' => $exam['exam_id']]);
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

// Get student's previous answers
$query = "SELECT question_id, answer FROM student_answers
          WHERE attempt_id = :attempt_id";
$stmt = $db->prepare($query);
$stmt->execute([':attempt_id' => $attempt_id]);
$answers = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Rest of the file would contain the same HTML/JS as start_exam.php
// for displaying questions, timer, and answer submission
// This should ideally be extracted to a shared template
include 'take_exam_template.php';