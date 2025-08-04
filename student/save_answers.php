<?php
// Enable explicit error logging
ini_set('log_errors', 1);
ini_set('error_log', 'c:/xampp/htdocs/cbt_exam/student/save_errors.log');

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Log start of request
error_log("\n\n=== New Save Request ===");
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);
error_log("POST Data: " . print_r($_POST, true));

try {
    // Only allow POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Check if student is logged in
    if (!isStudentLoggedIn()) {
        throw new Exception('Student not logged in');
    }

    $database = new Database();
    $db = $database->getConnection();
    error_log("Database connection established");

    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'])) {
        throw new Exception('Invalid CSRF token');
    }

    $attempt_id = isset($_POST['attempt_id']) ? (int)$_POST['attempt_id'] : 0;
    error_log("Attempt ID: $attempt_id");

    // Verify attempt belongs to student
    $query = "SELECT id, student_id, exam_id, is_submitted 
              FROM student_exam_attempts 
              WHERE id = :attempt_id AND student_id = :student_id";
    error_log("Verification Query: $query");
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':attempt_id' => $attempt_id,
        ':student_id' => $_SESSION['student_id']
    ]);
    $attempt = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$attempt) {
        throw new Exception('Exam attempt not found');
    }

    // Check if exam is already submitted
    if ($attempt['is_submitted']) {
        throw new Exception('Exam already submitted');
    }

    // Process answers
    $saved_questions = [];
    $answers = [];

    foreach ($_POST as $key => $value) {
        if (strpos($key, 'q') === 0) {
            $question_id = (int)substr($key, 1);
            // For radio buttons, only include if value is not empty
            // For text inputs, include even empty values to clear previous answers
            if (isset($_POST['q'.$question_id.'_type']) && $_POST['q'.$question_id.'_type'] === 'text') {
                $answers[$question_id] = $value;
            } elseif (!empty($value)) {
                $answers[$question_id] = $value;
            }
        }
    }
    error_log("Answers to save: " . print_r($answers, true));

    // Save each answer
    foreach ($answers as $question_id => $answer) {
        try {
            // Verify question belongs to the exam
            $query = "SELECT id FROM questions 
                      WHERE id = :question_id AND exam_id = :exam_id";
            error_log("Question verification query: $query");
            
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':question_id' => $question_id,
                ':exam_id' => $attempt['exam_id']
            ]);
            
            if ($stmt->fetch()) {
                // Check if answer already exists
                $query = "SELECT id FROM student_answers 
                          WHERE attempt_id = :attempt_id AND question_id = :question_id";
                error_log("Answer existence check: $query");
                
                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':attempt_id' => $attempt_id,
                    ':question_id' => $question_id
                ]);
                
                if ($stmt->fetch()) {
                    // Update existing answer
                    $query = "UPDATE student_answers
                              SET answer = :answer
                              WHERE attempt_id = :attempt_id AND question_id = :question_id";
                } else {
                    // Insert new answer
                    $query = "INSERT INTO student_answers 
                              (attempt_id, question_id, answer) 
                              VALUES 
                              (:attempt_id, :question_id, :answer)";
                }
                error_log("Save query: $query");
                
                $stmt = $db->prepare($query);
                $success = $stmt->execute([
                    ':attempt_id' => $attempt_id,
                    ':question_id' => $question_id,
                    ':answer' => $answer
                ]);
                
                if ($success) {
                    $saved_questions[] = $question_id;
                    error_log("Successfully saved answer for question $question_id");
                } else {
                    $errorInfo = $stmt->errorInfo();
                    error_log("Failed to save answer: " . print_r($errorInfo, true));
                    throw new Exception("Database error: " . $errorInfo[2]);
                }
            }
        } catch (Exception $e) {
            error_log("Error saving answer: " . $e->getMessage());
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'error' => 'Failed to save answer',
                'details' => $e->getMessage(),
                'query' => $query,
                'params' => [
                    'attempt_id' => $attempt_id,
                    'question_id' => $question_id
                ]
            ]));
        }
    }

    // For auto-save requests, return JSON response
    if (isset($_POST['auto_save'])) {
        header('Content-Type: application/json');
        // Return all questions with their current answer state
        $all_questions = [];
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'q') === 0 && $key !== 'csrf_token' && $key !== 'attempt_id') {
                $qid = substr($key, 1);
                $all_questions[$qid] = !empty($value);
            }
        }
        
        echo json_encode([
            'success' => true,
            'saved_questions' => $saved_questions,
            'all_questions' => $all_questions
        ]);
        exit;
    }

    // For manual save, redirect back to exam
    $_SESSION['message'] = 'Answers saved successfully!';
    header("Location: start_exam.php?exam_id={$attempt['exam_id']}");
    exit;

} catch (Exception $e) {
    error_log("Global error: " . $e->getMessage());
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'error' => 'System error',
        'details' => $e->getMessage()
    ]));
}
?>