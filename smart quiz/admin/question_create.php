<?php
/**
 * Create Question Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = trim($_POST['question_text'] ?? '');
    $option1 = trim($_POST['option1'] ?? '');
    $option2 = trim($_POST['option2'] ?? '');
    $option3 = trim($_POST['option3'] ?? '');
    $option4 = trim($_POST['option4'] ?? '');
    $correct_answer = intval($_POST['correct_answer'] ?? 1);
    $explanation = trim($_POST['explanation'] ?? '');
    $points = intval($_POST['points'] ?? 1);
    
    if (empty($question_text) || empty($option1) || empty($option2) || empty($option3) || empty($option4) || $quiz_id == 0) {
        $error = 'All fields are required';
    } elseif ($correct_answer < 1 || $correct_answer > 4) {
        $error = 'Correct answer must be between 1 and 4';
    } else {
        // Insert question
        $stmt = $conn->prepare("INSERT INTO questions (quiz_id, question_text, correct_answer, explanation, points) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isisi", $quiz_id, $question_text, $correct_answer, $explanation, $points);
        
        if ($stmt->execute()) {
            $question_id = $conn->insert_id;
            
            // Insert options
            $options = [$option1, $option2, $option3, $option4];
            $opt_stmt = $conn->prepare("INSERT INTO options (question_id, option_text, option_number) VALUES (?, ?, ?)");
            
            foreach ($options as $index => $opt_text) {
                $opt_num = $index + 1;
                $opt_stmt->bind_param("isi", $question_id, $opt_text, $opt_num);
                $opt_stmt->execute();
            }
            $opt_stmt->close();
            
            $success = 'Question created successfully!';
            if (isset($_GET['quiz_id'])) {
                header("Location: quiz_edit.php?id=$quiz_id");
                exit;
            } else {
                header("Location: questions.php");
                exit;
            }
        } else {
            $error = 'Error creating question: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Get all quizzes
$quizzes = [];
$result = $conn->query("SELECT id, title FROM quizzes ORDER BY title");
while ($row = $result->fetch_assoc()) {
    $quizzes[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Question - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Create New Question</h2>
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
                    <div class="form-group">
                        <label for="quiz_id">Select Quiz *</label>
                        <select id="quiz_id" name="quiz_id" required>
                            <option value="">-- Select Quiz --</option>
                            <?php foreach ($quizzes as $quiz): ?>
                                <option value="<?php echo $quiz['id']; ?>" <?php echo $quiz_id == $quiz['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($quiz['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="question_text">Question Text *</label>
                        <textarea id="question_text" name="question_text" required><?php echo htmlspecialchars($_POST['question_text'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Options *</label>
                        <div class="options-container">
                            <div class="option-item">
                                <input type="radio" name="correct_answer" value="1" checked>
                                <input type="text" name="option1" placeholder="Option 1" required style="flex: 1;">
                            </div>
                            <div class="option-item">
                                <input type="radio" name="correct_answer" value="2">
                                <input type="text" name="option2" placeholder="Option 2" required style="flex: 1;">
                            </div>
                            <div class="option-item">
                                <input type="radio" name="correct_answer" value="3">
                                <input type="text" name="option3" placeholder="Option 3" required style="flex: 1;">
                            </div>
                            <div class="option-item">
                                <input type="radio" name="correct_answer" value="4">
                                <input type="text" name="option4" placeholder="Option 4" required style="flex: 1;">
                            </div>
                        </div>
                        <small style="color: #666;">Select the radio button next to the correct answer</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="explanation">Explanation</label>
                        <textarea id="explanation" name="explanation"><?php echo htmlspecialchars($_POST['explanation'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="points">Points</label>
                        <input type="number" id="points" name="points" value="<?php echo $_POST['points'] ?? 1; ?>" min="1">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create Question</button>
                    <?php if ($quiz_id > 0): ?>
                        <a href="quiz_edit.php?id=<?php echo $quiz_id; ?>" class="btn btn-secondary">Back to Quiz</a>
                    <?php else: ?>
                        <a href="questions.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
