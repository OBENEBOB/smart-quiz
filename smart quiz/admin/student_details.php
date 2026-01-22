<?php
/**
 * Student Details Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$user_id = intval($_GET['id'] ?? 0);

// Get student details
$student = null;
if ($user_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();
}

if (!$student) {
    header('Location: students.php');
    exit;
}

// Get student's quiz attempts
$attempts = [];
$result = $conn->prepare("
    SELECT qa.*, q.title as quiz_title, ps.score, ps.correct_answers, ps.total_questions
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    LEFT JOIN performance_stats ps ON qa.id = ps.attempt_id
    WHERE qa.user_id = ? AND qa.status = 'completed'
    ORDER BY qa.completed_at DESC
");
$result->bind_param("i", $user_id);
$result->execute();
$attempts_result = $result->get_result();
while ($row = $attempts_result->fetch_assoc()) {
    $attempts[] = $row;
}
$result->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Student Details</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="card">
                <h3>Student Information</h3>
                <table>
                    <tr>
                        <th>Full Name:</th>
                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Username:</th>
                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Registered:</th>
                        <td><?php echo date('F d, Y H:i', strtotime($student['created_at'])); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Quiz Attempts (<?php echo count($attempts); ?>)</h3>
                </div>
                <?php if (empty($attempts)): ?>
                    <p>No quiz attempts yet.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Quiz</th>
                                    <th>Score</th>
                                    <th>Correct</th>
                                    <th>Total Questions</th>
                                    <th>Time Taken</th>
                                    <th>Completed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attempts as $attempt): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                                        <td><strong><?php echo number_format($attempt['score'], 2); ?>%</strong></td>
                                        <td><?php echo $attempt['correct_answers']; ?></td>
                                        <td><?php echo $attempt['total_questions']; ?></td>
                                        <td><?php echo $attempt['time_taken'] ? gmdate('H:i:s', $attempt['time_taken']) : 'N/A'; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($attempt['completed_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <a href="students.php" class="btn btn-secondary">Back to Students</a>
        </div>
    </div>
</body>
</html>
