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

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method.';
    redirect('dashboard.php');
}

// Validate CSRF token
if (!validateCSRFToken($_POST['csrf_token'])) {
    $_SESSION['error'] = 'Invalid CSRF token.';
    redirect('dashboard.php');
}

$attempt_id = isset($_POST['attempt_id']) ? (int)$_POST['attempt_id'] : 0;

// Verify attempt belongs to student
$query = "SELECT sea.id, sea.student_id, sea.exam_id, sea.started_at, 
                 e.duration_minutes, e.negative_marking
          FROM student_exam_attempts sea
          JOIN exams e ON sea.exam_id = e.id
          WHERE sea.id = :attempt_id AND sea.student_id = :student_id";
$stmt = $db->prepare($query);
$stmt->execute([
    ':attempt_id' => $attempt_id,
    ':student_id' => $_SESSION['student_id']
]);
$attempt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attempt) {
    $_SESSION['error'] = 'Exam attempt not found.';
    redirect('dashboard.php');
}

// Check if exam is already submitted
$query = "SELECT is_submitted FROM student_exam_attempts WHERE id = :attempt_id";
$stmt = $db->prepare($query);
$stmt->execute([':attempt_id' => $attempt_id]);
if ($stmt->fetchColumn()) {
    $_SESSION['error'] = 'Exam already submitted.';
    redirect('dashboard.php');
}

// Process answers and calculate score
$total_questions = 0;
$correct_answers = 0;
$total_marks = 0;
$score = 0;

// Get all questions for this exam
$query = "SELECT id, correct_option, marks 
          FROM questions 
          WHERE exam_id = :exam_id";
$stmt = $db->prepare($query);
$stmt->execute([':exam_id' => $attempt['exam_id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_questions = count($questions);

foreach ($questions as $question) {
    $total_marks += $question['marks'];
    
    // Get student's answer
    $answer_key = 'q' . $question['id'];
    $student_answer = isset($_POST[$answer_key]) ? $_POST[$answer_key] : null;
    
    if ($student_answer !== null) {
        // Check if answer is correct
        $is_correct = ($student_answer === $question['correct_option']) ? 1 : 0;
        
        if ($is_correct) {
            $correct_answers++;
        } elseif ($attempt['negative_marking']) {
            // Deduct marks for wrong answer if negative marking is enabled
            $score -= $question['marks'];
        }
    }
}

// Calculate final score
if ($total_questions > 0) {
    $score += ($correct_answers / $total_questions) * 100;
    $score = max(0, $score); // Ensure score doesn't go below 0
}

// Mark attempt as submitted
$query = "UPDATE student_exam_attempts 
          SET submitted_at = NOW(), is_submitted = 1, score = :score 
          WHERE id = :attempt_id";
$stmt = $db->prepare($query);
$stmt->execute([
    ':score' => $score,
    ':attempt_id' => $attempt_id
]);

// Insert result into results table for admin reporting (without submitted_at)
$query = "INSERT INTO results (student_id, exam_id, raw_score)
          VALUES (:student_id, :exam_id, :raw_score)";
$stmt = $db->prepare($query);
$stmt->execute([
    ':student_id' => $attempt['student_id'],
    ':exam_id' => $attempt['exam_id'],
    ':raw_score' => $score
]);

// Log the exam submission
logAction('Submit exam', "Submitted exam ID {$attempt['exam_id']} with score {$score}%");

// Redirect to dashboard with success message
$_SESSION['success'] = 'Exam submitted successfully!';
redirect('dashboard.php');
?>