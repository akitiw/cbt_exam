
<?php
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();
// [Previous code until import section]

// Detect import type
$import_type = isset($_GET['type']) ? $_GET['type'] : 'question';


// File upload handling
$file = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['csv_file']['tmp_name'];
        $file = fopen($tmpName, 'r');
    } else {
        die('No file uploaded or upload error.');
    }
} else {
    // Show upload form if not POST
    if ($import_type === 'question') {
        echo '<div style="margin-bottom:10px;">';
        echo '<a href="../sql/question_import_template.csv" download style="color:#007bff;">Download Question CSV Template</a>';
        echo '</div>';
    } elseif ($import_type === 'student') {
        echo '<div style="margin-bottom:10px;">';
        echo '<a href="../sql/student_import_template.csv" download style="color:#007bff;">Download Student CSV Template</a>';
        echo '</div>';
    }
    echo '<form method="post" enctype="multipart/form-data">';
    echo '<label>Select CSV file: <input type="file" name="csv_file" required></label> ';
    echo '<button type="submit">Upload</button>';
    echo '</form>';
    exit;
}

$import_results = [];
$hasErrors = false;

if ($import_type === 'student') {
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Show all available exam IDs for reference
    $examList = $db->query('SELECT id FROM exams');
    $examIds = [];
    if ($examList) {
        while ($row = $examList->fetch(PDO::FETCH_ASSOC)) {
            $examIds[] = $row['id'];
        }
    }
    echo '<div style="background:#eef; border:1px solid #99f; padding:10px; margin-bottom:10px;">';
    echo '<b>Exam IDs in database:</b> ' . implode(', ', array_map('htmlspecialchars', $examIds));
    echo '</div>';
    // Bulk student import (with exam assignment)
    $headerSkipped = false;
    while (($row = fgetcsv($file)) !== false) {
        // Skip empty rows
        if (count(array_filter($row, 'strlen')) == 0) continue;

        // Skip and validate header row (first row)
        if (!$headerSkipped) {
            $headerSkipped = true;
            $headerNames = array_map('strtolower', array_map('trim', $row));
            $expectedHeaders = ['student_id', 'full_name', 'course', 'level', 'exam_id'];
            
            // Check if header matches expected format
            if (count(array_intersect($headerNames, $expectedHeaders)) >= 3) {
                continue; // Valid header found
            }
            
            // If we get here, header format is invalid
            $import_results[] = ['status'=>'error', 'message'=>'Invalid CSV format. Please use template: student_id,full_name,course,level,exam_id'];
            $hasErrors = true;
            continue;
        }

        $student_id = isset($row[0]) ? trim($row[0]) : '';
        $full_name = isset($row[1]) ? trim($row[1]) : '';
        $course = isset($row[2]) ? trim($row[2]) : '';
        $level = isset($row[3]) ? trim($row[3]) : '';
        $exam_id = isset($row[4]) ? trim($row[4]) : '';

        if (empty($student_id) || empty($full_name) || empty($course) || empty($level) || empty($exam_id)) {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Missing required fields for student_id='.$student_id.' exam_id='.$exam_id];
            continue;
        }

        // Robust exam_id match: allow string or integer, trim whitespace
        $exam_id_trimmed = trim((string)$exam_id);
        $foundExam = false;
        foreach ($examIds as $dbExamId) {
            if (trim((string)$dbExamId) === $exam_id_trimmed) {
                $foundExam = true;
                break;
            }
        }
        if (!$foundExam) {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Exam ID "'.$exam_id.'" does not exist for student_id='.$student_id];
            continue;
        }

        $data = [
            'student_id' => $student_id,
            'full_name' => $full_name,
            'course' => $course,
            'level' => $level,
            'exam_id' => $exam_id
        ];

        // Check if student exists
        $studentCheck = $db->prepare('SELECT id FROM students WHERE student_id = :student_id');
        $studentCheck->execute([':student_id' => $student_id]);
        $studentRow = $studentCheck->fetch();

        $studentId = null;
        if ($studentRow) {
            $studentId = $studentRow['id'];
        } else {
            // Insert new student
            $insertStudent = $db->prepare('INSERT INTO students (student_id, full_name, course, level) VALUES (:student_id, :full_name, :course, :level)');
            $insertStudent->execute([
                ':student_id' => $student_id,
                ':full_name' => $full_name,
                ':course' => $course,
                ':level' => $level
            ]);
            $studentId = $db->lastInsertId();
        }

        // Create exam assignment
        try {
            $assignExam = $db->prepare('INSERT INTO student_exam_assignments (student_id, exam_id) VALUES (:student_id, :exam_id)');
            $assignExam->execute([
                ':student_id' => $studentId,
                ':exam_id' => $exam_id
            ]);
            $import_results[] = ['status'=>'success', 'message'=>"Added: ".$student_id." (Exam: ".$exam_id.")"];
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $import_results[] = ['status'=>'error', 'message'=>'Skipped: Student '.$student_id.' already assigned to Exam '.$exam_id];
            } else {
                $import_results[] = ['status'=>'error', 'message'=>'Error: '.$e->getMessage()];
            }
        }
    }

    // Commit transaction if we have successful imports
    if (count($import_results) > 0) {
        $db->commit();
        $successCount = 0;
        foreach ($import_results as $result) {
            if ($result['status'] === 'success') $successCount++;
        }
        
        if ($successCount > 0) {
            echo '<p style="color:green;">'.$successCount.' student(s) imported successfully.</p>';
            echo '<a href="dashboard.php" style="display:inline-block;margin-top:20px;">Back to Dashboard</a>';
            exit;
        }
    }
    
    // If we get here, there were no successful imports
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo '<p style="color:red;">No students were imported. Please check:<br>'
        . '- CSV format matches template (student_id,full_name,course,level,exam_id)<br>'
        . '- No empty required fields<br>'
        . '- Valid exam IDs</p>';
    echo '<a href="dashboard.php" style="display:inline-block;margin-top:20px;">Back to Dashboard</a>';
    exit;
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $import_results[] = ['status'=>'error', 'message'=>'Error: '.$e->getMessage()];
    $hasErrors = true;
}
} else {
    // Bulk question import (CSV Exam ID logic)
    // Show all exam IDs for debugging
    $examList = $db->query('SELECT id FROM exams');
    $examIds = [];
    if ($examList) {
        while ($row = $examList->fetch(PDO::FETCH_ASSOC)) {
            $examIds[] = $row['id'];
        }
    }
    echo '<div style="background:#eef; border:1px solid #99f; padding:10px; margin-bottom:10px;">';
    echo '<b>Exam IDs in database:</b> ' . implode(', ', array_map('htmlspecialchars', $examIds));
    echo '</div>';
    // Check if question_order column exists
    $hasQuestionOrder = false;
    try {
        $result = $db->query("SHOW COLUMNS FROM questions LIKE 'question_order'");
        if ($result && $result->rowCount() > 0) {
            $hasQuestionOrder = true;
        }
    } catch (Exception $e) {}
    $headerSkipped = false;
    while (($row = fgetcsv($file)) !== false) {
        // Skip empty rows
        if (count(array_filter($row, 'strlen')) == 0) continue;

        // Skip header row (first row)
        if (!$headerSkipped) {
            // Check for header by matching known header names
            $headerSkipped = true;
            $headerNames = array_map('strtolower', $row);
            if (in_array('question', $headerNames) || in_array('exam id', $headerNames)) continue;
        }

        // Default values (assume: 0=Exam ID, 1=Question, 2=Option A, 3=Option B, 4=Option C, 5=Option D, 6=Correct Option, 7=Question Type, 8=Marks)
        $csv_exam_id = isset($row[0]) ? trim($row[0]) : '';
        $question_text = isset($row[1]) ? trim($row[1]) : '';
        $option_a = isset($row[2]) ? trim($row[2]) : '';
        $option_b = isset($row[3]) ? trim($row[3]) : '';
        $option_c = isset($row[4]) ? trim($row[4]) : '';
        $option_d = isset($row[5]) ? trim($row[5]) : '';
        $correct_option = isset($row[6]) ? strtoupper(trim($row[6])) : '';
        $raw_type = isset($row[7]) ? strtolower(trim($row[7])) : '';
        // Normalize question type
        if (in_array($raw_type, ['mcq', 'multiple choice', 'multiple_choice', 'multiple-choice'])) {
            $question_type = 'mcq';
        } elseif (in_array($raw_type, ['true_false', 'true/false', 'truefalse', 'tf'])) {
            $question_type = 'true_false';
        } elseif (in_array($raw_type, ['fill_blank', 'fill-in-the-blank', 'fillintheblank', 'fib'])) {
            $question_type = 'fill_blank';
        } else {
            // Fallback: if empty or unrecognized, default to mcq and log a warning
            if (empty($raw_type)) {
                $question_type = 'mcq';
                $import_results[] = ['status'=>'error', 'message'=>'Warning: Question type empty, defaulted to MCQ for question: '.substr($question_text,0,30)];
            } else {
                $question_type = 'mcq';
                $import_results[] = ['status'=>'error', 'message'=>'Warning: Unknown question type "'.$raw_type.'", defaulted to MCQ for question: '.substr($question_text,0,30)];
            }
        }
        $marks = isset($row[8]) ? (int)$row[8] : 1;

        // Validate required fields
        if (empty($csv_exam_id)) {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Exam ID missing in CSV row'];
            continue;
        }
        if (empty($question_text)) {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Empty question text'];
            continue;
        }

        // Check if exam ID exists (case-insensitive, trimmed)
        $examCheck = $db->prepare('SELECT id FROM exams WHERE LOWER(TRIM(id)) = LOWER(TRIM(:id))');
        $examCheck->execute([':id' => $csv_exam_id]);
        $examRow = $examCheck->fetch();
        if (!$examRow) {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Exam ID "'.$csv_exam_id.'" does not exist'];
            continue;
        }

        // Handle different question types
        if ($question_type === 'mcq') {
            if (empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d)) {
                $import_results[] = ['status'=>'error', 'message'=>'Skipped: MCQ missing options'];
                continue;
            }
            if (empty($correct_option)) {
                $import_results[] = ['status'=>'error', 'message'=>'Skipped: MCQ missing correct answer'];
                continue;
            }
        } elseif ($question_type === 'true_false') {
            // For true/false, only correct_option is needed (should be TRUE or FALSE)
            $option_a = 'True';
            $option_b = 'False';
            $option_c = '';
            $option_d = '';
            if (!in_array($correct_option, ['TRUE','FALSE'])) {
                $import_results[] = ['status'=>'error', 'message'=>'Skipped: True/False correct answer must be TRUE or FALSE'];
                continue;
            }
        } elseif ($question_type === 'fill_blank') {
            // For fill-in-the-blank, only question_text and correct_option are needed
            $option_a = $option_b = $option_c = $option_d = '';
            if (empty($correct_option)) {
                $import_results[] = ['status'=>'error', 'message'=>'Skipped: Fill-in-the-blank missing answer'];
                continue;
            }
        } else {
            $import_results[] = ['status'=>'error', 'message'=>'Skipped: Unknown question type'];
            continue;
        }

        $data = [
            'exam_id' => $csv_exam_id,
            'question_text' => $question_text,
            'option_a' => $option_a,
            'option_b' => $option_b,
            'option_c' => $option_c,
            'option_d' => $option_d,
            'correct_option' => $correct_option,
            'question_type' => $question_type,
            'marks' => $marks
        ];

        try {
            $query = $hasQuestionOrder
                ? "INSERT INTO questions SET exam_id = :exam_id, question_text = :question_text, option_a = :option_a, option_b = :option_b, option_c = :option_c, option_d = :option_d, correct_option = :correct_option, question_type = :question_type, marks = :marks, question_order = (SELECT IFNULL(MAX(question_order),0)+1 FROM questions q WHERE q.exam_id = :exam_id)"
                : "INSERT INTO questions SET exam_id = :exam_id, question_text = :question_text, option_a = :option_a, option_b = :option_b, option_c = :option_c, option_d = :option_d, correct_option = :correct_option, question_type = :question_type, marks = :marks";
            $stmt = $db->prepare($query);
            $stmt->execute($data);
            $import_results[] = ['status'=>'success', 'message'=>"Added: ".substr($data['question_text'],0,30)];
        } catch (PDOException $e) {
            $import_results[] = ['status'=>'error', 'message'=>"Error: ".$e->getMessage()];
        }
    }
}
// Only show import results if there are errors
if ($hasErrors) {
    echo '<h2>Import Results</h2>';
    $successCount = 0;
    $errorCount = 0;
    foreach ($import_results as $result) {
        if ($result['status'] === 'success') $successCount++;
        else $errorCount++;
    }
    if ($successCount > 0) {
        echo '<p style="color:green;">' . $successCount . ' student(s) uploaded successfully.</p>';
    }
    if ($errorCount > 0) {
        echo '<p style="color:red;">' . $errorCount . ' record(s) failed to upload.</p>';
    }
    echo '<a href="students.php" style="display:inline-block;margin-top:20px;">Back to Students</a>';
}