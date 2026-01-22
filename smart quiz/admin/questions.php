<?php
/**
 * Question Management Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $question_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    if ($stmt->execute()) {
        $success = 'Question deleted successfully';
    } else {
        $error = 'Error deleting question';
    }
    $stmt->close();
}

// Get filter
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

// Get all questions
$questions = [];
$sql = "SELECT q.*, qz.title as quiz_title FROM questions q JOIN quizzes qz ON q.quiz_id = qz.id";
if ($quiz_id > 0) {
    $sql .= " WHERE q.quiz_id = ?";
    $sql .= " ORDER BY q.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql .= " ORDER BY q.id DESC";
    $result = $conn->query($sql);
}

if ($result) {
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
}

// Get all quizzes for filter
$quizzes = [];
$quiz_result = $conn->query("SELECT id, title FROM quizzes ORDER BY title");
while ($q = $quiz_result->fetch_assoc()) {
    $quizzes[] = $q;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Management - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Question Management</h2>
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
                    <h3>All Questions</h3>
                    <a href="question_create.php" class="btn btn-primary">Add New Question</a>
                </div>
                
                <div class="filters-container">
                    <form method="GET">
                        <div class="filters-grid">
                            <div class="form-group">
                                <label for="quiz_id">Filter by Quiz</label>
                                <select id="quiz_id" name="quiz_id" onchange="this.form.submit()">
                                    <option value="0">All Quizzes</option>
                                    <?php foreach ($quizzes as $quiz): ?>
                                        <option value="<?php echo $quiz['id']; ?>" <?php echo $quiz_id == $quiz['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($quiz['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                
                <?php if (empty($questions)): ?>
                    <p>No questions found. <a href="question_create.php">Add one</a></p>
                <?php else: ?>
                    <?php foreach ($questions as $index => $question): ?>
                        <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                            <p><strong>Q<?php echo $index + 1; ?>:</strong> <?php echo htmlspecialchars($question['question_text']); ?></p>
                            <p style="color: #666; font-size: 14px;">Quiz: <?php echo htmlspecialchars($question['quiz_title']); ?></p>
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
                                <a href="?delete=<?php echo $question['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
