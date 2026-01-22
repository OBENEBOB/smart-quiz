<?php
/**
 * Quiz Results Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireStudentLogin();

$attempt_id = intval($_GET['attempt_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Get attempt details
$attempt = null;
if ($attempt_id > 0) {
    $stmt = $conn->prepare("
        SELECT qa.*, q.title as quiz_title, q.topic, q.difficulty, ps.score, ps.correct_answers, ps.wrong_answers, ps.total_questions
        FROM quiz_attempts qa
        JOIN quizzes q ON qa.quiz_id = q.id
        LEFT JOIN performance_stats ps ON qa.id = ps.attempt_id
        WHERE qa.id = ? AND qa.user_id = ?
    ");
    $stmt->bind_param("ii", $attempt_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $attempt = $result->fetch_assoc();
    $stmt->close();
}

if (!$attempt) {
    header('Location: dashboard.php');
    exit;
}

// Get detailed results
$results = [];
$stmt = $conn->prepare("
    SELECT qr.*, q.question_text, q.correct_answer, q.explanation, q.points
    FROM quiz_results qr
    JOIN questions q ON qr.question_id = q.id
    WHERE qr.attempt_id = ?
    ORDER BY q.id
");
$stmt->bind_param("i", $attempt_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    // Get options for this question
    $opt_stmt = $conn->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY option_number");
    $opt_stmt->bind_param("i", $row['question_id']);
    $opt_stmt->execute();
    $opt_result = $opt_stmt->get_result();
    $row['options'] = [];
    while ($opt = $opt_result->fetch_assoc()) {
        $row['options'][] = $opt;
    }
    $opt_stmt->close();
    $results[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Quiz Results</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="card">
                <h3><?php echo htmlspecialchars($attempt['quiz_title']); ?></h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>Score</h4>
                        <div class="stat-value"><?php echo number_format($attempt['score'], 2); ?>%</div>
                    </div>
                    <div class="stat-card">
                        <h4>Correct Answers</h4>
                        <div class="stat-value" style="color: var(--success-color);"><?php echo $attempt['correct_answers']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h4>Wrong Answers</h4>
                        <div class="stat-value" style="color: var(--danger-color);"><?php echo $attempt['wrong_answers']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h4>Total Questions</h4>
                        <div class="stat-value"><?php echo $attempt['total_questions']; ?></div>
                    </div>
                    <?php if ($attempt['time_taken']): ?>
                        <div class="stat-card">
                            <h4>Time Taken</h4>
                            <div class="stat-value"><?php echo gmdate('H:i:s', $attempt['time_taken']); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                <p style="margin-top: 20px;"><strong>Completed:</strong> <?php echo date('F d, Y H:i', strtotime($attempt['completed_at'])); ?></p>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Question Review</h3>
                </div>
                
                <?php foreach ($results as $index => $result): ?>
                    <div class="question-card" style="margin-bottom: 20px;">
                        <div class="question-number">
                            Question <?php echo $index + 1; ?>
                            <?php if ($result['is_correct']): ?>
                                <span class="badge badge-success">Correct</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Incorrect</span>
                            <?php endif; ?>
                        </div>
                        <div class="question-text"><?php echo htmlspecialchars($result['question_text']); ?></div>
                        
                        <ul class="options-list">
                            <?php foreach ($result['options'] as $option): ?>
                                <li class="option-item-quiz <?php 
                                    if ($option['option_number'] == $result['correct_answer']) echo 'correct';
                                    if ($option['option_number'] == $result['selected_option'] && !$result['is_correct']) echo 'incorrect';
                                ?>">
                                    <?php if ($option['option_number'] == $result['correct_answer']): ?>
                                        <strong>✓ Correct Answer:</strong>
                                    <?php endif; ?>
                                    <?php if ($option['option_number'] == $result['selected_option']): ?>
                                        <strong>Your Answer:</strong>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($option['option_text']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        
                        <?php if ($result['explanation']): ?>
                            <p style="margin-top: 15px; padding: 10px; background: #e7f3ff; border-radius: 5px;">
                                <strong>Explanation:</strong> <?php echo htmlspecialchars($result['explanation']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="quiz_search.php" class="btn btn-primary">Take Another Quiz</a>
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
