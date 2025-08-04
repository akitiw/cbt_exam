<?php
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Fetch all exams for dropdown
$exams = $db->query('SELECT id, title FROM exams ORDER BY id');
$examOptions = [];
if ($exams) {
    while ($row = $exams->fetch(PDO::FETCH_ASSOC)) {
        $examOptions[] = $row;
    }
}

// Handle exam selection
$selected_exam = isset($_GET['exam_id']) ? trim($_GET['exam_id']) : '';

// Handle Excel download
if ($selected_exam && isset($_GET['download']) && $_GET['download'] === 'excel') {
    $query = "SELECT s.student_id AS reg_number, s.full_name, r.raw_score AS score
              FROM results r
              JOIN students s ON r.student_id = s.id
              WHERE r.exam_id = :exam_id
              ORDER BY r.raw_score DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([':exam_id' => $selected_exam]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="exam_results_' . $selected_exam . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Student ID', 'Name', 'Score']);
    foreach ($results as $row) {
        fputcsv($output, [$row['reg_number'], $row['full_name'], $row['score']]);
    }
    fclose($output);
    exit;
}

// Show exam selection form
echo '<h2>View Exam Results</h2>';
echo '<form method="get" style="margin-bottom:20px;">';
echo '<label>Select Exam: <select name="exam_id" required>'; 
echo '<option value="">-- Select Exam --</option>';
foreach ($examOptions as $exam) {
    $selected = ($selected_exam === $exam['id']) ? 'selected' : '';
    echo '<option value="'.htmlspecialchars($exam['id']).'" '.$selected.'>'.htmlspecialchars($exam['title']).' (ID: '.htmlspecialchars($exam['id']).')</option>';
}
echo '</select></label> ';
echo '<button type="submit">View Results</button>';
if ($selected_exam) {
    echo ' <a href="results.php?exam_id=' . urlencode($selected_exam) . '&download=excel" style="margin-left:15px; color:#007bff; font-weight:bold;">Download Excel</a>';
}
echo '</form>';

// Handle PDF download
if ($selected_exam && isset($_GET['download']) && $_GET['download'] === 'pdf') {
    $query = "SELECT s.student_id AS 'Student ID', s.full_name AS 'Full Name',
                     r.raw_score AS 'Score', e.title AS 'Exam Title'
              FROM results r
              JOIN students s ON r.student_id = s.id
              JOIN exams e ON r.exam_id = e.id
              WHERE r.exam_id = :exam_id
              ORDER BY r.raw_score DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([':exam_id' => $selected_exam]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($results)) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="exam_results_'.$selected_exam.'.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Output headers
        fputcsv($output, array_keys($results[0]));
        
        // Output data
        foreach ($results as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    } else {
        $error = "No results found for this exam";
    }
}

if ($selected_exam) {
    // Fetch results for selected exam (join on students.id)
    $query = "SELECT s.student_id AS reg_number, s.full_name, e.title AS exam_title, r.raw_score AS score
              FROM results r
              JOIN students s ON r.student_id = s.id
              JOIN exams e ON r.exam_id = e.id
              WHERE r.exam_id = :exam_id
              ORDER BY r.raw_score DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([':exam_id' => $selected_exam]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results && count($results) > 0) {
        echo '<h3>Results for Exam: '.htmlspecialchars($results[0]['exam_title']).' (ID: '.htmlspecialchars($selected_exam).')</h3>';
        echo '<table border="1" cellpadding="6" style="border-collapse:collapse; background:#fff;">';
        echo '<tr style="background:#eef;"><th>Student ID</th><th>Name</th><th>Score</th></tr>';
        foreach ($results as $row) {
            echo '<tr>';
            echo '<td>'.htmlspecialchars($row['reg_number']).'</td>';
            echo '<td>'.htmlspecialchars($row['full_name']).'</td>';
            echo '<td>'.number_format($row['score'],2).'</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>No results found for this exam.</p>';
    }
}

echo '<a href="dashboard.php" style="display:inline-block;margin-top:20px;">Back to Dashboard</a>';
