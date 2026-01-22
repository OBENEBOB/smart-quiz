<?php
/**
 * Student Dashboard
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireStudentLogin();

$user_id = $_SESSION['user_id'];

// Get student statistics
$stats = [];

// Total attempts
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM quiz_attempts WHERE user_id = ? AND status = 'completed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats['total_attempts'] = $result->fetch_assoc()['count'];
$stmt->close();

// Average score
$stmt = $conn->prepare("SELECT AVG(score) as avg FROM performance_stats ps JOIN quiz_attempts qa ON ps.attempt_id = qa.id WHERE qa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$avg_score = $result->fetch_assoc()['avg'];
$stats['avg_score'] = $avg_score ? number_format($avg_score, 2) : 0;
$stmt->close();

// Recent attempts
$recent_attempts = [];
$stmt = $conn->prepare("
    SELECT qa.*, q.title as quiz_title, ps.score, ps.correct_answers, ps.total_questions
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    LEFT JOIN performance_stats ps ON qa.id = ps.attempt_id
    WHERE qa.user_id = ? AND qa.status = 'completed'
    ORDER BY qa.completed_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_attempts[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Student Dashboard</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Attempts</h4>
                    <div class="stat-value"><?php echo $stats['total_attempts']; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Average Score</h4>
                    <div class="stat-value"><?php echo $stats['avg_score']; ?>%</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Recent Quiz Attempts</h3>
                    <a href="quiz_search.php" class="btn btn-primary">Take a Quiz</a>
                </div>
                <?php if (empty($recent_attempts)): ?>
                    <p>No quiz attempts yet. <a href="quiz_search.php">Take your first quiz!</a></p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Quiz</th>
                                    <th>Score</th>
                                    <th>Correct</th>
                                    <th>Total Questions</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_attempts as $attempt): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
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
