<?php
/**
 * Admin Dashboard
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

// Get statistics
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Admin Dashboard</h2>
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
                    <h3>Recent Quiz Attempts</h3>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Quiz</th>
                                <th>Score</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("
                                SELECT ps.score, ps.created_at, u.username, q.title 
                                FROM performance_stats ps
                                JOIN users u ON ps.user_id = u.id
                                JOIN quizzes q ON ps.quiz_id = q.id
                                ORDER BY ps.created_at DESC
                                LIMIT 10
                            ");
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td>" . number_format($row['score'], 2) . "%</td>";
                                    echo "<td>" . date('M d, Y H:i', strtotime($row['created_at'])) . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center;'>No attempts yet</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
