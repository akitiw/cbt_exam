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

$attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

// Verify attempt belongs to student
$query = "SELECT sea.*, e.title, e.description, e.pass_mark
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
    $_SESSION['error'] = 'Results not found.';
    redirect('dashboard.php');
}

// Check if exam was submitted
if (!$attempt['is_submitted']) {
    $_SESSION['error'] = 'Exam not yet submitted.';
    redirect('dashboard.php');
}

// Get all questions with student answers

// Check if question_order column exists
$hasQuestionOrder = false;
try {
    $result = $db->query("SHOW COLUMNS FROM questions LIKE 'question_order'");
    if ($result && $result->rowCount() > 0) {
        $hasQuestionOrder = true;
    }
} catch (Exception $e) {}

$orderBy = $hasQuestionOrder ? 'q.question_order, q.id' : 'q.id';
$query = "SELECT q.*, sa.answer, sa.is_correct
          FROM questions q
          LEFT JOIN student_answers sa ON q.id = sa.question_id AND sa.attempt_id = :attempt_id
          WHERE q.exam_id = :exam_id
          ORDER BY $orderBy";
$stmt = $db->prepare($query);
$stmt->execute([
    ':attempt_id' => $attempt_id,
    ':exam_id' => $attempt['exam_id']
]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_questions = count($questions);
$correct_answers = 0;
$total_marks = 0;
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Block students from viewing results
if (isStudentLoggedIn()) {
    $_SESSION['error'] = 'You are not allowed to view results.';
    redirect('dashboard.php');
}

// ...existing code for admin result view...
        
        .score-display {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 20px 0;
        }
        
        .pass {
            color: var(--success-color);
        }
        
        .fail {
            color: var(--danger-color);
        }
        
        .question-result {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .correct {
            border-left: 5px solid var(--success-color);
        }
        
        .incorrect {
            border-left: 5px solid var(--danger-color);
        }
        
        .question-text {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .student-answer {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
        }
        
        .correct-answer {
            background-color: #e6f7e6;
            border-left: 3px solid var(--success-color);
            padding: 10px;
            margin-top: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: var(--gray-color);
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 24px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="results-container">
        <div class="results-header">
            <h1>Exam Results: <?php echo htmlspecialchars($attempt['title']); ?></h1>
            <p><?php echo htmlspecialchars($attempt['description']); ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Score</h3>
                <p><?php echo number_format($score, 2); ?>%</p>
            </div>
            <div class="stat-card">
                <h3>Correct Answers</h3>
                <p><?php echo $correct_answers; ?> / <?php echo $total_questions; ?></p>
            </div>
            <div class="stat-card">
                <h3>Status</h3>
                <p class="<?php echo strtolower($pass_status); ?>"><?php echo $pass_status; ?></p>
            </div>
        </div>
        
        <h2>Question Breakdown</h2>
        
        <?php foreach ($questions as $index => $question): ?>
        <div class="question-result <?php echo $question['is_correct'] ? 'correct' : 'incorrect'; ?>">
            <div class="question-text">
                <?php echo ($index + 1) . '. ' . htmlspecialchars($question['question_text']); ?>
            </div>
            
            <?php if ($question['question_type'] !== 'fill_blank'): ?>
                <div>Your answer: 
                    <strong>
                        <?php 
                        if ($question['answer']) {
                            echo htmlspecialchars($question['answer']) . 
                                 ' (' . ($question['is_correct'] ? 'Correct' : 'Incorrect') . ')';
                        } else {
                            echo 'Not answered';
                        }
                        ?>
                    </strong>
                </div>
                
                <?php if (!$question['is_correct']): ?>
                    <div class="correct-answer">
                        Correct answer: <?php echo htmlspecialchars($question['correct_option']); ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div>Your answer: 
                    <strong><?php echo $question['answer'] ? htmlspecialchars($question['answer']) : 'Not answered'; ?></strong>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 10px;">
                Marks: <?php echo $question['is_correct'] ? $question['marks'] : ($attempt['negative_marking'] ? -$question['marks'] : 0); ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>