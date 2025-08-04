<?php
// Show all errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/database.php';
// Create database connection
$database = new Database();
$db = $database->getConnection();

// Get exam_id from GET parameter, fallback to 0 if not set
$exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

// Try to use question_order if it exists, otherwise fallback to id only
$orderBy = 'id';
try {
    // Check if question_order column exists
    $result = $db->query("SHOW COLUMNS FROM questions LIKE 'question_order'");
    if ($result && $result->rowCount() > 0) {
        $orderBy = 'COALESCE(question_order, id), id';
    }
} catch (Exception $e) {
    // Fallback to id if any error
    $orderBy = 'id';
}

$query = "SELECT * FROM questions WHERE exam_id = :exam_id ORDER BY $orderBy";
$stmt = $db->prepare($query);
$stmt->execute([':exam_id' => $exam_id]);

$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle add, edit, delete actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = trim($_POST['question_text'] ?? '');
    $option_a = trim($_POST['option_a'] ?? '');
    $option_b = trim($_POST['option_b'] ?? '');
    $option_c = trim($_POST['option_c'] ?? '');
    $option_d = trim($_POST['option_d'] ?? '');
    $correct_option = strtoupper(trim($_POST['correct_option'] ?? ''));
    $question_type = strtolower(trim($_POST['question_type'] ?? 'mcq'));
    $marks = (int)($_POST['marks'] ?? 1);

    // Validation
    if (empty($question_text)) {
        $error = 'Question text is required.';
    } elseif ($question_type === 'mcq' && (empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d))) {
        $error = 'All MCQ options are required.';
    } elseif ($question_type === 'mcq' && empty($correct_option)) {
        $error = 'Correct option is required for MCQ.';
    } elseif ($question_type === 'true_false' && !in_array($correct_option, ['TRUE','FALSE'])) {
        $error = 'Correct option for True/False must be TRUE or FALSE.';
    } elseif ($question_type === 'fill_blank' && empty($correct_option)) {
        $error = 'Answer is required for fill-in-the-blank.';
    }

    if (!$error) {
        if ($action === 'edit' && $edit_id) {
            // Update question
            $query = "UPDATE questions SET question_text = :question_text, option_a = :option_a, option_b = :option_b, option_c = :option_c, option_d = :option_d, correct_option = :correct_option, question_type = :question_type, marks = :marks WHERE id = :id AND exam_id = :exam_id";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':question_text' => $question_text,
                ':option_a' => $question_type === 'mcq' ? $option_a : ($question_type === 'true_false' ? 'True' : ''),
                ':option_b' => $question_type === 'mcq' ? $option_b : ($question_type === 'true_false' ? 'False' : ''),
                ':option_c' => $question_type === 'mcq' ? $option_c : '',
                ':option_d' => $question_type === 'mcq' ? $option_d : '',
                ':correct_option' => $correct_option,
                ':question_type' => $question_type,
                ':marks' => $marks,
                ':id' => $edit_id,
                ':exam_id' => $exam_id
            ]);
            $message = 'Question updated successfully!';
            $action = '';
        } else {
            // Insert new question
            $query = "INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, question_type, marks, question_order) VALUES (:exam_id, :question_text, :option_a, :option_b, :option_c, :option_d, :correct_option, :question_type, :marks, (SELECT IFNULL(MAX(question_order),0)+1 FROM questions WHERE exam_id = :exam_id))";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':exam_id' => $exam_id,
                ':question_text' => $question_text,
                ':option_a' => $question_type === 'mcq' ? $option_a : ($question_type === 'true_false' ? 'True' : ''),
                ':option_b' => $question_type === 'mcq' ? $option_b : ($question_type === 'true_false' ? 'False' : ''),
                ':option_c' => $question_type === 'mcq' ? $option_c : '',
                ':option_d' => $question_type === 'mcq' ? $option_d : '',
                ':correct_option' => $correct_option,
                ':question_type' => $question_type,
                ':marks' => $marks
            ]);
            $message = 'Question added successfully!';
        }
        // Refresh questions list
        header('Location: questions.php?exam_id=' . $exam_id . '&msg=' . urlencode($message));
        exit;
    }
}

// Handle delete
if ($action === 'delete' && $edit_id) {
    $stmt = $db->prepare("DELETE FROM questions WHERE id = :id AND exam_id = :exam_id");
    $stmt->execute([':id' => $edit_id, ':exam_id' => $exam_id]);
    $message = 'Question deleted successfully!';
    header('Location: questions.php?exam_id=' . $exam_id . '&msg=' . urlencode($message));
    exit;
}

// If editing, fetch question
$edit_question = null;
if ($action === 'edit' && $edit_id) {
    $stmt = $db->prepare("SELECT * FROM questions WHERE id = :id AND exam_id = :exam_id");
    $stmt->execute([':id' => $edit_id, ':exam_id' => $exam_id]);
    $edit_question = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Questions</title>
</head>
<body>
<h1>Questions List</h1>
<p>
    <a href="import.php?type=question<?php echo $exam_id > 0 ? '&exam_id=' . $exam_id : ''; ?>" class="btn btn-primary">Bulk Import Questions</a>
</p>

<?php if ($message): ?>
    <div style="color: green;"><?php echo $message; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div style="color: red;"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Add/Edit Question Form -->
<h2><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> Question</h2>
<form method="post" action="">
    <label>Question Text:<br>
        <textarea name="question_text" required rows="2" cols="60"><?php echo htmlspecialchars($edit_question['question_text'] ?? ($_POST['question_text'] ?? '')); ?></textarea>
    </label><br>
    <label>Question Type:
        <select name="question_type" id="question_type" onchange="toggleOptions()">
            <option value="mcq" <?php if (($edit_question['question_type'] ?? ($_POST['question_type'] ?? 'mcq')) === 'mcq') echo 'selected'; ?>>MCQ</option>
            <option value="true_false" <?php if (($edit_question['question_type'] ?? ($_POST['question_type'] ?? '')) === 'true_false') echo 'selected'; ?>>True/False</option>
            <option value="fill_blank" <?php if (($edit_question['question_type'] ?? ($_POST['question_type'] ?? '')) === 'fill_blank') echo 'selected'; ?>>Fill in the Blank</option>
        </select>
    </label><br>
    <div id="mcq_options">
        <label>Option A: <input type="text" name="option_a" value="<?php echo htmlspecialchars($edit_question['option_a'] ?? ($_POST['option_a'] ?? '')); ?>"></label><br>
        <label>Option B: <input type="text" name="option_b" value="<?php echo htmlspecialchars($edit_question['option_b'] ?? ($_POST['option_b'] ?? '')); ?>"></label><br>
        <label>Option C: <input type="text" name="option_c" value="<?php echo htmlspecialchars($edit_question['option_c'] ?? ($_POST['option_c'] ?? '')); ?>"></label><br>
        <label>Option D: <input type="text" name="option_d" value="<?php echo htmlspecialchars($edit_question['option_d'] ?? ($_POST['option_d'] ?? '')); ?>"></label><br>
    </div>
    <div id="tf_options" style="display:none;">
        <label>Correct Option: 
            <select name="correct_option_tf">
                <option value="TRUE" <?php if (($edit_question['correct_option'] ?? ($_POST['correct_option'] ?? '')) === 'TRUE') echo 'selected'; ?>>TRUE</option>
                <option value="FALSE" <?php if (($edit_question['correct_option'] ?? ($_POST['correct_option'] ?? '')) === 'FALSE') echo 'selected'; ?>>FALSE</option>
            </select>
        </label><br>
    </div>
    <div id="fill_options" style="display:none;">
        <label>Answer: <input type="text" name="correct_option_fill" value="<?php echo htmlspecialchars($edit_question['correct_option'] ?? ($_POST['correct_option'] ?? '')); ?>"></label><br>
    </div>
    <label>Correct Option (for MCQ): <input type="text" name="correct_option" value="<?php echo htmlspecialchars($edit_question['correct_option'] ?? ($_POST['correct_option'] ?? '')); ?>"></label><br>
    <label>Marks: <input type="number" name="marks" value="<?php echo htmlspecialchars($edit_question['marks'] ?? ($_POST['marks'] ?? 1)); ?>" min="1"></label><br>
    <button type="submit"><?php echo $action === 'edit' ? 'Update' : 'Add'; ?> Question</button>
    <?php if ($action === 'edit'): ?>
        <a href="questions.php?exam_id=<?php echo $exam_id; ?>">Cancel</a>
    <?php endif; ?>
</form>

<script>
function toggleOptions() {
    var type = document.getElementById('question_type').value;
    document.getElementById('mcq_options').style.display = (type === 'mcq') ? '' : 'none';
    document.getElementById('tf_options').style.display = (type === 'true_false') ? '' : 'none';
    document.getElementById('fill_options').style.display = (type === 'fill_blank') ? '' : 'none';
}
window.onload = toggleOptions;
</script>

<h2>All Questions</h2>
<?php if (empty($questions)): ?>
    <p>No questions found for this exam.</p>
<?php else: ?>
    <table border="1" cellpadding="5" cellspacing="0">
        <tr>
            <th>Question</th>
            <th>Type</th>
            <th>Marks</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($questions as $q): ?>
        <tr>
            <td><?php echo htmlspecialchars($q['question_text'] ?? '[No question text]'); ?></td>
            <td><?php echo htmlspecialchars($q['question_type']); ?></td>
            <td><?php echo htmlspecialchars($q['marks']); ?></td>
            <td>
                <a href="questions.php?exam_id=<?php echo $exam_id; ?>&action=edit&id=<?php echo $q['id']; ?>">Edit</a> |
                <a href="questions.php?exam_id=<?php echo $exam_id; ?>&action=delete&id=<?php echo $q['id']; ?>" onclick="return confirm('Delete this question?');">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</body>
</html>