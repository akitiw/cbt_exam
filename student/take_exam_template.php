<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taking Exam - CBT Exam System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .exam-header {
            background-color: var(--dark-color);
            color: white;
            padding: 15px;
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .timer {
            font-size: 1.5rem;
            font-weight: bold;
            color: #fff;
        }
        
        .time-warning {
            color: #ffcc00;
        }
        
        .time-critical {
            color: #ff3333;
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            50% { opacity: 0.5; }
        }
        
        .exam-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .question-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .question-text {
            font-size: 1.2rem;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        .option-label {
            display: block;
            margin-bottom: 10px;
            cursor: pointer;
        }
        
        .option-input {
            margin-right: 10px;
        }
        
        .exam-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        
        .navigation-buttons {
            display: flex;
            gap: 10px;
        }
        
        .progress-indicator {
            text-align: center;
            margin: 10px 0;
        }
        
        .save-status {
            display: none; /* Hide from view but keep functionality */
        }
    </style>
</head>
<body>
    <div class="exam-header">
        <div class="exam-title"><?php echo htmlspecialchars($exam['title'] ?? 'Exam'); ?></div>
        <div class="timer" id="timer">
            Time remaining: <span id="time-display"><?php echo floor($remaining_time/60); ?>:<?php echo str_pad($remaining_time%60, 2, '0', STR_PAD_LEFT); ?></span>
        </div>
    </div>

    <div class="exam-container">
        <form id="exam-form" method="POST" action="submit_exam.php">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="attempt_id" value="<?php echo $attempt_id; ?>">
            
            <?php foreach ($questions as $index => $question): ?>
            <div class="question-container" id="question-<?php echo $question['id']; ?>">
                <div class="question-text">
                    <?php echo ($index + 1) . '. ' . htmlspecialchars($question['question_text']); ?>
                </div>
                
                <?php if ($question['question_type'] === 'mcq'): ?>
                    <label class="option-label">
                        <input type="hidden" name="q<?php echo $question['id']; ?>_type" value="radio">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>"
                               value="A" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'A' ? 'checked' : ''; ?>>
                        A) <?php echo htmlspecialchars($question['option_a']); ?>
                    </label>
                    <label class="option-label">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>" 
                               value="B" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'B' ? 'checked' : ''; ?>>
                        B) <?php echo htmlspecialchars($question['option_b']); ?>
                    </label>
                    <label class="option-label">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>" 
                               value="C" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'C' ? 'checked' : ''; ?>>
                        C) <?php echo htmlspecialchars($question['option_c']); ?>
                    </label>
                    <label class="option-label">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>" 
                               value="D" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'D' ? 'checked' : ''; ?>>
                        D) <?php echo htmlspecialchars($question['option_d']); ?>
                    </label>
                <?php elseif ($question['question_type'] === 'true_false'): ?>
                    <label class="option-label">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>" 
                               value="A" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'A' ? 'checked' : ''; ?>>
                        A) True
                    </label>
                    <label class="option-label">
                        <input type="radio" class="option-input" name="q<?php echo $question['id']; ?>" 
                               value="B" <?php echo isset($answers[$question['id']]) && $answers[$question['id']] === 'B' ? 'checked' : ''; ?>>
                        B) False
                    </label>
                <?php else: ?>
                    <div class="form-group">
                        <label for="q<?php echo $question['id']; ?>">Your answer:</label>
                        <input type="hidden" name="q<?php echo $question['id']; ?>_type" value="text">
                        <input type="text" id="q<?php echo $question['id']; ?>" name="q<?php echo $question['id']; ?>"
                               value="<?php echo isset($answers[$question['id']]) ? htmlspecialchars($answers[$question['id']]) : ''; ?>">
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div class="exam-footer">
                <div class="navigation-buttons">
                    <button type="button" id="prev-btn" class="btn btn-secondary">Previous</button>
                    <button type="button" id="next-btn" class="btn btn-secondary">Next</button>
                </div>
                
                <div>
                    <button type="submit" class="btn btn-primary">Submit Exam</button>
                </div>
            </div>
        </form>
        
        <div class="progress-indicator">
            <?php foreach ($questions as $index => $question): ?>
                <a href="#question-<?php echo $question['id']; ?>" class="btn btn-sm <?php
                $hasAnswer = false;
                if ($question['question_type'] === 'mcq' || $question['question_type'] === 'true_false') {
                    $hasAnswer = isset($answers[$question['id']]) && $answers[$question['id']] !== '';
                } else {
                    $hasAnswer = isset($answers[$question['id']]) && trim($answers[$question['id']]) !== '';
                }
                echo $hasAnswer ? 'btn-success' : 'btn-secondary';
                ?>">
                    <?php echo $index + 1; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        // Timer functionality
        let remainingSeconds = <?php echo $remaining_time; ?>;
        
        const timerElement = document.getElementById('time-display');
        const timerContainer = document.getElementById('timer');
        
        function updateTimer() {
            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = remainingSeconds % 60;
            
            timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            // Change color based on remaining time
            if (remainingSeconds <= 300) { // 5 minutes
                timerElement.classList.add('time-critical');
                timerElement.classList.remove('time-warning');
            } else if (remainingSeconds <= 600) { // 10 minutes
                timerElement.classList.add('time-warning');
                timerElement.classList.remove('time-critical');
            } else {
                timerElement.classList.remove('time-warning', 'time-critical');
            }
            
            if (remainingSeconds <= 0) {
                clearInterval(timerInterval);
                timerElement.textContent = "Time's up!";
                document.getElementById('exam-form').submit();
            }
            
            remainingSeconds--;
        }
        
        const timerInterval = setInterval(updateTimer, 1000);
        updateTimer(); // Initial call
        
        // Auto-save functionality
        let saveInProgress = false;
        const saveStatus = document.getElementById('save-status');
        
        function autoSave() {
            if (saveInProgress) return;
            
            saveInProgress = true;
            saveStatus.textContent = "Saving...";
            
            const formData = new FormData(document.getElementById('exam-form'));
            formData.append('auto_save', '1');
            
            fetch('save_answers.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    saveStatus.textContent = "Last saved: " + new Date().toLocaleTimeString();
                    
                    // Update indicators based on server response
                    if (data.all_questions) {
                        Object.entries(data.all_questions).forEach(([qid, hasAnswer]) => {
                            const indicator = document.querySelector(`.progress-indicator a[href="#question-${qid}"]`);
                            if (indicator) {
                                indicator.classList.toggle('btn-success', hasAnswer);
                                indicator.classList.toggle('btn-secondary', !hasAnswer);
                            }
                        });
                    } else {
                        // Fallback to client-side check
                        document.querySelectorAll('.progress-indicator a').forEach(indicator => {
                            const qid = indicator.getAttribute('href').replace('#question-','');
                            const questionType = document.querySelector(`input[name="q${qid}_type"]`)?.value;
                            let hasAnswer = false;
                            
                            if (questionType === 'radio') {
                                hasAnswer = document.querySelector(`input[name="q${qid}"]:checked`) !== null;
                            } else {
                                const textInput = document.querySelector(`input[name="q${qid}"]`);
                                hasAnswer = textInput && textInput.value.trim() !== '';
                            }

                            indicator.classList.toggle('btn-success', hasAnswer);
                            indicator.classList.toggle('btn-secondary', !hasAnswer);
                        });
                    }
                } else {
                    saveStatus.textContent = "Save failed: " + (data.error || "Please try again");
                    console.error("Save error details:", data);
                }
            })
            .catch(error => {
                saveStatus.textContent = "Save error: " + error.message;
                console.error("Save failed:", error);
            })
            .finally(() => {
                saveInProgress = false;
            });
        }
        
        // Set up auto-save every 30 seconds
        setInterval(autoSave, 30000);
        
        // Save on answer change
        document.querySelectorAll('input[type="radio"], input[type="text"]').forEach(input => {
            input.addEventListener('change', autoSave);
        });
        
        // Navigation buttons
        const questions = document.querySelectorAll('.question-container');
        let currentQuestionIndex = 0;
        
        function showQuestion(index) {
            questions.forEach((q, i) => {
                q.style.display = i === index ? 'block' : 'none';
            });
            
            document.getElementById('prev-btn').disabled = index === 0;
            document.getElementById('next-btn').disabled = index === questions.length - 1;
        }
        
        document.getElementById('prev-btn').addEventListener('click', () => {
            if (currentQuestionIndex > 0) {
                currentQuestionIndex--;
                showQuestion(currentQuestionIndex);
            }
        });
        
        document.getElementById('next-btn').addEventListener('click', () => {
            if (currentQuestionIndex < questions.length - 1) {
                currentQuestionIndex++;
                showQuestion(currentQuestionIndex);
            }
        });
        
        // Show first question initially
        showQuestion(0);
        
        // Prevent navigation away during exam (only if not submitting)
        let submitting = false;
        window.addEventListener('beforeunload', (e) => {
            if (!saveInProgress && !submitting) {
                e.preventDefault();
                e.returnValue = 'Your answers may not be saved. Are you sure you want to leave?';
            }
        });

        // Confirm before submitting exam
        document.getElementById('exam-form').addEventListener('submit', function(e) {
            if (!submitting) {
                e.preventDefault();
                if (confirm('Are you sure you want to submit your exam?')) {
                    submitting = true;
                    this.submit();
                }
            }
        });
    </script>
</body>
</html>