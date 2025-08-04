<?php
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Fetch all students for dropdown
$students = $db->query('SELECT id, student_id, full_name FROM students ORDER BY full_name');
$studentOptions = [];
if ($students) {
    while ($row = $students->fetch(PDO::FETCH_ASSOC)) {
        $studentOptions[] = $row;
    }
}

// Fetch all exams for dropdown
$exams = $db->query('SELECT id, title FROM exams ORDER BY id');
$examOptions = [];
if ($exams) {
    while ($row = $exams->fetch(PDO::FETCH_ASSOC)) {
        $examOptions[] = $row;
    }
}

$selected_student = isset($_GET['student_id']) ? trim($_GET['student_id']) : '';
$selected_exam = isset($_GET['exam_id']) ? trim($_GET['exam_id']) : '';

// Show selection form
echo '<h2>View Individual Student Result</h2>';
echo '<form method="get" style="margin-bottom:20px;">';
echo '<label>Student: <select name="student_id" required>';
echo '<option value="">-- Select Student --</option>';
foreach ($studentOptions as $student) {
    $selected = ($selected_student === $student['id']) ? 'selected' : '';
    echo '<option value="'.htmlspecialchars($student['id']).'" '.$selected.'>'.htmlspecialchars($student['full_name']).' (Reg No: '.htmlspecialchars($student['student_id']).')</option>';
}
echo '</select></label> ';
echo '<label>Exam: <select name="exam_id" required>';
echo '<option value="">-- Select Exam --</option>';
foreach ($examOptions as $exam) {
    $selected = ($selected_exam === $exam['id']) ? 'selected' : '';
    echo '<option value="'.htmlspecialchars($exam['id']).'" '.$selected.'>'.htmlspecialchars($exam['title']).' (ID: '.htmlspecialchars($exam['id']).')</option>';
}
echo '</select></label> ';
echo '<button type="submit">View Result</button>';
echo '</form>';

if ($selected_student && $selected_exam) {
    // Fetch result for selected student and exam (join on students.id)
    $query = "SELECT s.student_id AS reg_number, s.full_name, e.title AS exam_title, r.score
              FROM results r
              JOIN students s ON r.student_id = s.id
              JOIN exams e ON r.exam_id = e.id
              WHERE r.student_id = :student_id AND r.exam_id = :exam_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':student_id' => $selected_student, ':exam_id' => $selected_exam]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo '<h3>Result for '.htmlspecialchars($result['full_name']).' (Reg No: '.htmlspecialchars($result['reg_number']).')<br>Exam: '.htmlspecialchars($result['exam_title']).' (ID: '.htmlspecialchars($selected_exam).')</h3>';
        echo '<table border="1" cellpadding="6" style="border-collapse:collapse; background:#fff;">';
        echo '<tr style="background:#eef;"><th>Score</th></tr>';
        echo '<tr>';
        echo '<td>'.number_format($result['score'],2).'</td>';
        echo '</tr>';
        echo '</table>';
    } else {
        echo '<p>No result found for this student and exam.</p>';
    }
}

echo '<a href="dashboard.php" style="display:inline-block;margin-top:20px;">Back to Dashboard</a>';
