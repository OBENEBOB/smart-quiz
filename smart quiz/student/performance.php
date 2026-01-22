<?php
/**
 * Performance Tracking Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireStudentLogin();

$user_id = $_SESSION['user_id'];

// Get all attempts
$attempts = [];
$stmt = $conn->prepare("
    SELECT qa.*, q.title as quiz_title, q.topic, q.difficulty, ps.score, ps.correct_answers, ps.total_questions
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    LEFT JOIN performance_stats ps ON qa.id = ps.attempt_id
    WHERE qa.user_id = ? AND qa.status = 'completed'
    ORDER BY qa.completed_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attempts[] = $row;
}
$stmt->close();

// Calculate topic performance
$topic_performance = [];
foreach ($attempts as $attempt) {
    $topic = $attempt['topic'];
    if (!isset($topic_performance[$topic])) {
        $topic_performance[$topic] = [
            'attempts' => 0,
            'total_score' => 0,
            'scores' => []
        ];
    }
    $topic_performance[$topic]['attempts']++;
    $topic_performance[$topic]['total_score'] += $attempt['score'];
    $topic_performance[$topic]['scores'][] = $attempt['score'];
}

// Calculate averages
foreach ($topic_performance as $topic => &$data) {
    $data['avg_score'] = $data['total_score'] / $data['attempts'];
    $data['best_score'] = max($data['scores']);
    $data['worst_score'] = min($data['scores']);
}

// Calculate difficulty performance
$difficulty_performance = [];
foreach ($attempts as $attempt) {
    $difficulty = $attempt['difficulty'];
    if (!isset($difficulty_performance[$difficulty])) {
        $difficulty_performance[$difficulty] = [
            'attempts' => 0,
            'total_score' => 0
        ];
    }
    $difficulty_performance[$difficulty]['attempts']++;
    $difficulty_performance[$difficulty]['total_score'] += $attempt['score'];
}

foreach ($difficulty_performance as $difficulty => &$data) {
    $data['avg_score'] = $data['total_score'] / $data['attempts'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Performance - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>My Performance</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <?php if (!empty($topic_performance)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Topic Performance</h3>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Topic</th>
                                    <th>Attempts</th>
                                    <th>Average Score</th>
                                    <th>Best Score</th>
                                    <th>Worst Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topic_performance as $topic => $data): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($topic); ?></td>
                                        <td><?php echo $data['attempts']; ?></td>
                                        <td><?php echo number_format($data['avg_score'], 2); ?>%</td>
                                        <td><?php echo number_format($data['best_score'], 2); ?>%</td>
                                        <td><?php echo number_format($data['worst_score'], 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($difficulty_performance)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Difficulty Performance</h3>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Difficulty</th>
                                    <th>Attempts</th>
                                    <th>Average Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($difficulty_performance as $difficulty => $data): ?>
                                    <tr>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($difficulty); ?></span></td>
                                        <td><?php echo $data['attempts']; ?></td>
                                        <td><?php echo number_format($data['avg_score'], 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>Quiz History</h3>
                </div>
                <?php if (empty($attempts)): ?>
                    <p>No quiz attempts yet. <a href="quiz_search.php">Take your first quiz!</a></p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Quiz</th>
                                    <th>Topic</th>
                                    <th>Difficulty</th>
                                    <th>Score</th>
                                    <th>Correct</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attempts as $attempt): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                                        <td><?php echo htmlspecialchars($attempt['topic']); ?></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($attempt['difficulty']); ?></span></td>
                                        <td><strong><?php echo number_format($attempt['score'], 2); ?>%</strong></td>
                                        <td><?php echo $attempt['correct_answers']; ?></td>
                                        <td><?php echo $attempt['total_questions']; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($attempt['completed_at'])); ?></td>
                                        <td><a href="results.php?attempt_id=<?php echo $attempt['id']; ?>" class="btn btn-success btn-sm">View Details</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
