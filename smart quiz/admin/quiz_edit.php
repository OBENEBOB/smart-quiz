<?php
/**
 * Edit Quiz Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$quiz_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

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
    header('Location: quizzes.php');
    exit;
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'Easy';
    $genre = $_POST['genre'] ?? 'Practice';
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title) || empty($topic) || empty($category)) {
        $error = 'Title, Topic, and Category are required';
    } else {
        $stmt = $conn->prepare("UPDATE quizzes SET title = ?, topic = ?, category = ?, difficulty = ?, genre = ?, description = ? WHERE id = ?");
        $stmt->bind_param("ssssssi", $title, $topic, $category, $difficulty, $genre, $description, $quiz_id);
        
        if ($stmt->execute()) {
            $success = 'Quiz updated successfully!';
            $quiz['title'] = $title;
            $quiz['topic'] = $topic;
            $quiz['category'] = $category;
            $quiz['difficulty'] = $difficulty;
            $quiz['genre'] = $genre;
            $quiz['description'] = $description;
        } else {
            $error = 'Error updating quiz: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Get questions for this quiz
$questions = [];
$result = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id");
$result->bind_param("i", $quiz_id);
$result->execute();
$questions_result = $result->get_result();
while ($row = $questions_result->fetch_assoc()) {
    // Get options for each question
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
$result->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Quiz - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Edit Quiz</h2>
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
                            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="topic">Topic *</label>
                            <input type="text" id="topic" name="topic" value="<?php echo htmlspecialchars($quiz['topic']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <input type="text" id="category" name="category" value="<?php echo htmlspecialchars($quiz['category']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty">Difficulty *</label>
                            <select id="difficulty" name="difficulty" required>
                                <option value="Easy" <?php echo $quiz['difficulty'] === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                                <option value="Medium" <?php echo $quiz['difficulty'] === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="Hard" <?php echo $quiz['difficulty'] === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="genre">Genre *</label>
                            <select id="genre" name="genre" required>
                                <option value="Practice" <?php echo $quiz['genre'] === 'Practice' ? 'selected' : ''; ?>>Practice</option>
                                <option value="Exam" <?php echo $quiz['genre'] === 'Exam' ? 'selected' : ''; ?>>Exam</option>
                                <option value="Adaptive" <?php echo $quiz['genre'] === 'Adaptive' ? 'selected' : ''; ?>>Adaptive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php echo htmlspecialchars($quiz['description']); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Quiz</button>
                    <a href="quizzes.php" class="btn btn-secondary">Back to Quizzes</a>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Questions (<?php echo count($questions); ?>)</h3>
                    <a href="question_create.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary">Add Question</a>
                </div>
                
                <?php if (empty($questions)): ?>
                    <p>No questions yet. <a href="question_create.php?quiz_id=<?php echo $quiz_id; ?>">Add one</a></p>
                <?php else: ?>
                    <?php foreach ($questions as $index => $question): ?>
                        <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                            <p><strong>Q<?php echo $index + 1; ?>:</strong> <?php echo htmlspecialchars($question['question_text']); ?></p>
                            <div class="options-container">
                                <?php foreach ($question['options'] as $opt): ?>
                                    <div class="option-item">
                                        <input type="radio" disabled <?php echo $opt['option_number'] == $question['correct_answer'] ? 'checked' : ''; ?>>
                                        <label><?php echo htmlspecialchars($opt['option_text']); ?></label>
                                        <?php if ($opt['option_number'] == $question['correct_answer']): ?>
                                            <span class="badge badge-success">Correct</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($question['explanation']): ?>
                                <p style="margin-top: 10px; color: #666;"><em>Explanation: <?php echo htmlspecialchars($question['explanation']); ?></em></p>
                            <?php endif; ?>
                            <div style="margin-top: 10px;">
                                <a href="question_edit.php?id=<?php echo $question['id']; ?>" class="btn btn-success btn-sm">Edit</a>
                                <a href="questions.php?delete=<?php echo $question['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
