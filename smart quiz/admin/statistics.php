<?php
/**
 * Statistics Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

// Get overall statistics
$stats = [];

// Total students
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_students'] = $result->fetch_assoc()['count'];

// Total quizzes
$result = $conn->query("SELECT COUNT(*) as count FROM quizzes");
$stats['total_quizzes'] = $result->fetch_assoc()['count'];

// Total questions
$result = $conn->query("SELECT COUNT(*) as count FROM questions");
$stats['total_questions'] = $result->fetch_assoc()['count'];

// Total attempts
$result = $conn->query("SELECT COUNT(*) as count FROM quiz_attempts WHERE status = 'completed'");
$stats['total_attempts'] = $result->fetch_assoc()['count'];

// Average score
$result = $conn->query("SELECT AVG(score) as avg FROM performance_stats");
$avg_score = $result->fetch_assoc()['avg'];
$stats['avg_score'] = $avg_score ? number_format($avg_score, 2) : 0;

// Topic-based performance
$topic_stats = [];
$result = $conn->query("
    SELECT topic, 
           COUNT(*) as attempts,
           AVG(score) as avg_score,
           MAX(score) as max_score,
           MIN(score) as min_score
    FROM performance_stats
    GROUP BY topic
    ORDER BY attempts DESC
");
while ($row = $result->fetch_assoc()) {
    $topic_stats[] = $row;
}

// Difficulty-based performance
$difficulty_stats = [];
$result = $conn->query("
    SELECT ps.difficulty,
           COUNT(*) as attempts,
           AVG(ps.score) as avg_score
    FROM performance_stats ps
    GROUP BY ps.difficulty
    ORDER BY ps.difficulty
");
while ($row = $result->fetch_assoc()) {
    $difficulty_stats[] = $row;
}

// Top performing students
$top_students = [];
$result = $conn->query("
    SELECT u.username, u.full_name,
           COUNT(ps.id) as attempts,
           AVG(ps.score) as avg_score
    FROM users u
    JOIN performance_stats ps ON u.id = ps.user_id
    GROUP BY u.id
    HAVING attempts > 0
    ORDER BY avg_score DESC
    LIMIT 10
");
while ($row = $result->fetch_assoc()) {
    $top_students[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Statistics</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Students</h4>
                    <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Total Quizzes</h4>
                    <div class="stat-value"><?php echo $stats['total_quizzes']; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Total Questions</h4>
                    <div class="stat-value"><?php echo $stats['total_questions']; ?></div>
                </div>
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
                    <h3>Topic-Based Performance</h3>
                </div>
                <?php if (empty($topic_stats)): ?>
                    <p>No data available yet.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Topic</th>
                                    <th>Attempts</th>
                                    <th>Average Score</th>
                                    <th>Highest Score</th>
                                    <th>Lowest Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topic_stats as $stat): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($stat['topic']); ?></td>
                                        <td><?php echo $stat['attempts']; ?></td>
                                        <td><?php echo number_format($stat['avg_score'], 2); ?>%</td>
                                        <td><?php echo number_format($stat['max_score'], 2); ?>%</td>
                                        <td><?php echo number_format($stat['min_score'], 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Difficulty-Based Performance</h3>
                </div>
                <?php if (empty($difficulty_stats)): ?>
                    <p>No data available yet.</p>
                <?php else: ?>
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
                                <?php foreach ($difficulty_stats as $stat): ?>
                                    <tr>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($stat['difficulty']); ?></span></td>
                                        <td><?php echo $stat['attempts']; ?></td>
                                        <td><?php echo number_format($stat['avg_score'], 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Top Performing Students</h3>
                </div>
                <?php if (empty($top_students)): ?>
                    <p>No data available yet.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student Name</th>
                                    <th>Username</th>
                                    <th>Attempts</th>
                                    <th>Average Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_students as $index => $student): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td><?php echo $student['attempts']; ?></td>
                                        <td><strong><?php echo number_format($student['avg_score'], 2); ?>%</strong></td>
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
