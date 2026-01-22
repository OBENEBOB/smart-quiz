<?php
/**
 * Create Quiz Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'Easy';
    $genre = $_POST['genre'] ?? 'Practice';
    $description = trim($_POST['description'] ?? '');
    $admin_id = $_SESSION['admin_id'];
    
    if (empty($title) || empty($topic) || empty($category)) {
        $error = 'Title, Topic, and Category are required';
    } else {
        $stmt = $conn->prepare("INSERT INTO quizzes (title, topic, category, difficulty, genre, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $title, $topic, $category, $difficulty, $genre, $description, $admin_id);
        
        if ($stmt->execute()) {
            $quiz_id = $conn->insert_id;
            $success = 'Quiz created successfully!';
            header("Location: quiz_edit.php?id=$quiz_id");
            exit;
        } else {
            $error = 'Error creating quiz: ' . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Create New Quiz</h2>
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
                <form method="POST">
                    <div class="quiz-form-grid">
                        <div class="form-group">
                            <label for="title">Quiz Title *</label>
                            <input type="text" id="title" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="topic">Topic *</label>
                            <input type="text" id="topic" name="topic" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <input type="text" id="category" name="category" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty">Difficulty *</label>
                            <select id="difficulty" name="difficulty" required>
                                <option value="Easy">Easy</option>
                                <option value="Medium">Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="genre">Genre *</label>
                            <select id="genre" name="genre" required>
                                <option value="Practice">Practice</option>
                                <option value="Exam">Exam</option>
                                <option value="Adaptive">Adaptive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create Quiz</button>
                    <a href="quizzes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
