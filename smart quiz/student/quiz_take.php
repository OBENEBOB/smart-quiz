<?php
/**
 * Take Quiz Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireStudentLogin();

$quiz_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Get quiz details
$quiz = null;
if ($quiz_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $quiz = $result->fetch_assoc();
    $stmt->close();
}

if (!$quiz) {
    header('Location: quiz_search.php');
    exit;
}

// Get questions for this quiz
$questions = [];
$stmt = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id");
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    // Get options
    $opt_stmt = $conn->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY option_number");
    $opt_stmt->bind_param("i", $row['id']);
    $opt_stmt->execute();
    $opt_result = $opt_stmt->get_result();
    $row['options'] = [];
    while ($opt = $opt_result->fetch_assoc()) {
        $row['options'][] = $opt;
    }
    $opt_stmt->close();
    $questions[] = $row;
}
$stmt->close();

if (empty($questions)) {
    header('Location: quiz_search.php');
    exit;
}

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create quiz attempt
    $stmt = $conn->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, started_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("ii", $user_id, $quiz_id);
    $stmt->execute();
    $attempt_id = $conn->insert_id;
    $stmt->close();
    
    $start_time = time();
    $correct_count = 0;
    $total_questions = count($questions);
    
    // Process answers
    foreach ($questions as $question) {
        $selected_option = intval($_POST['question_' . $question['id']] ?? 0);
        $is_correct = ($selected_option == $question['correct_answer']) ? 1 : 0;
        
        if ($is_correct) {
            $correct_count++;
        }
        
        // Save result
        $stmt = $conn->prepare("INSERT INTO quiz_results (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiii", $attempt_id, $question['id'], $selected_option, $is_correct);
        $stmt->execute();
        $stmt->close();
    }
    
    // Calculate score
    $score = ($correct_count / $total_questions) * 100;
    $wrong_count = $total_questions - $correct_count;
    $time_taken = time() - $start_time;
    
    // Update attempt
    $stmt = $conn->prepare("UPDATE quiz_attempts SET completed_at = NOW(), time_taken = ?, status = 'completed' WHERE id = ?");
    $stmt->bind_param("ii", $time_taken, $attempt_id);
    $stmt->execute();
    $stmt->close();
    
    // Save performance stats
    $stmt = $conn->prepare("INSERT INTO performance_stats (user_id, quiz_id, attempt_id, score, total_questions, correct_answers, wrong_answers, topic, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiidiiiss", $user_id, $quiz_id, $attempt_id, $score, $total_questions, $correct_count, $wrong_count, $quiz['topic'], $quiz['difficulty']);
    $stmt->execute();
    $stmt->close();
    
    // Redirect to results page
    header("Location: results.php?attempt_id=$attempt_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz - <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2><?php echo htmlspecialchars($quiz['title']); ?></h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="quiz-container">
                <div class="card">
                    <h3>Quiz Information</h3>
                    <p><strong>Topic:</strong> <?php echo htmlspecialchars($quiz['topic']); ?></p>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($quiz['category']); ?></p>
                    <p><strong>Difficulty:</strong> <span class="badge badge-info"><?php echo htmlspecialchars($quiz['difficulty']); ?></span></p>
                    <p><strong>Total Questions:</strong> <?php echo count($questions); ?></p>
                    <?php if ($quiz['description']): ?>
                        <p><strong>Description:</strong> <?php echo htmlspecialchars($quiz['description']); ?></p>
                    <?php endif; ?>
                </div>
                
                <form method="POST" id="quizForm">
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="question-card">
                            <div class="question-number">Question <?php echo $index + 1; ?> of <?php echo count($questions); ?></div>
                            <div class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></div>
                            
                            <ul class="options-list">
                                <?php foreach ($question['options'] as $option): ?>
                                    <li class="option-item-quiz">
                                        <label>
                                            <input type="radio" name="question_<?php echo $question['id']; ?>" value="<?php echo $option['option_number']; ?>" required>
                                            <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="quiz-nav">
                        <a href="quiz_search.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Submit Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
