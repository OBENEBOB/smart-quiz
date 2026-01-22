<?php
/**
 * Quiz Management Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $quiz_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ?");
    $stmt->bind_param("i", $quiz_id);
    if ($stmt->execute()) {
        $success = 'Quiz deleted successfully';
    } else {
        $error = 'Error deleting quiz';
    }
    $stmt->close();
}

// Get all quizzes
$quizzes = [];
$result = $conn->query("
    SELECT q.*, a.username as created_by_name 
    FROM quizzes q 
    LEFT JOIN admins a ON q.created_by = a.id 
    ORDER BY q.created_at DESC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $quizzes[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Management - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Quiz Management</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>All Quizzes</h3>
                    <a href="quiz_create.php" class="btn btn-primary">Create New Quiz</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Topic</th>
                                <th>Category</th>
                                <th>Difficulty</th>
                                <th>Genre</th>
                                <th>Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($quizzes)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center;">No quizzes found. <a href="quiz_create.php">Create one</a></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($quizzes as $quiz): ?>
                                    <tr>
                                        <td><?php echo $quiz['id']; ?></td>
                                        <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['topic']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['category']); ?></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($quiz['difficulty']); ?></span></td>
                                        <td><?php echo htmlspecialchars($quiz['genre']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['created_by_name']); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="quiz_edit.php?id=<?php echo $quiz['id']; ?>" class="btn btn-success btn-sm">Edit</a>
                                                <a href="?delete=<?php echo $quiz['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
