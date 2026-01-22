<?php
/**
 * Edit Question Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireAdminLogin();

$question_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

// Get question details
$question = null;
if ($question_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM questions WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $question = $result->fetch_assoc();
    $stmt->close();
    
    if ($question) {
        // Get options
        $stmt = $conn->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY option_number");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $question['options'] = [];
        while ($opt = $result->fetch_assoc()) {
            $question['options'][] = $opt;
        }
        $stmt->close();
    }
}

if (!$question) {
    header('Location: questions.php');
    exit;
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = trim($_POST['question_text'] ?? '');
    $option1 = trim($_POST['option1'] ?? '');
    $option2 = trim($_POST['option2'] ?? '');
    $option3 = trim($_POST['option3'] ?? '');
    $option4 = trim($_POST['option4'] ?? '');
    $correct_answer = intval($_POST['correct_answer'] ?? 1);
    $explanation = trim($_POST['explanation'] ?? '');
    $points = intval($_POST['points'] ?? 1);
    
    if (empty($question_text) || empty($option1) || empty($option2) || empty($option3) || empty($option4)) {
        $error = 'All fields are required';
    } elseif ($correct_answer < 1 || $correct_answer > 4) {
        $error = 'Correct answer must be between 1 and 4';
    } else {
        // Update question
        $stmt = $conn->prepare("UPDATE questions SET question_text = ?, correct_answer = ?, explanation = ?, points = ? WHERE id = ?");
        $stmt->bind_param("sisii", $question_text, $correct_answer, $explanation, $points, $question_id);
        
        if ($stmt->execute()) {
            // Update options
            $options = [$option1, $option2, $option3, $option4];
            $opt_stmt = $conn->prepare("UPDATE options SET option_text = ? WHERE question_id = ? AND option_number = ?");
            
            foreach ($options as $index => $opt_text) {
                $opt_num = $index + 1;
                $opt_stmt->bind_param("sii", $opt_text, $question_id, $opt_num);
                $opt_stmt->execute();
            }
            $opt_stmt->close();
            
            $success = 'Question updated successfully!';
            $question['question_text'] = $question_text;
            $question['correct_answer'] = $correct_answer;
            $question['explanation'] = $explanation;
            $question['points'] = $points;
            $question['options'][0]['option_text'] = $option1;
            $question['options'][1]['option_text'] = $option2;
            $question['options'][2]['option_text'] = $option3;
            $question['options'][3]['option_text'] = $option4;
        } else {
            $error = 'Error updating question: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Get quiz info
$quiz_stmt = $conn->prepare("SELECT id, title FROM quizzes WHERE id = ?");
$quiz_stmt->bind_param("i", $question['quiz_id']);
$quiz_stmt->execute();
$quiz_result = $quiz_stmt->get_result();
$quiz = $quiz_result->fetch_assoc();
$quiz_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Question - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Edit Question</h2>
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
                <p><strong>Quiz:</strong> <?php echo htmlspecialchars($quiz['title']); ?></p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="question_text">Question Text *</label>
                        <textarea id="question_text" name="question_text" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Options *</label>
                        <div class="options-container">
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <div class="option-item">
                                    <input type="radio" name="correct_answer" value="<?php echo $i + 1; ?>" <?php echo $question['correct_answer'] == ($i + 1) ? 'checked' : ''; ?>>
                                    <input type="text" name="option<?php echo $i + 1; ?>" value="<?php echo htmlspecialchars($question['options'][$i]['option_text']); ?>" required style="flex: 1;">
                                </div>
                            <?php endfor; ?>
                        </div>
                        <small style="color: #666;">Select the radio button next to the correct answer</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="explanation">Explanation</label>
                        <textarea id="explanation" name="explanation"><?php echo htmlspecialchars($question['explanation']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="points">Points</label>
                        <input type="number" id="points" name="points" value="<?php echo $question['points']; ?>" min="1">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Question</button>
                    <a href="quiz_edit.php?id=<?php echo $question['quiz_id']; ?>" class="btn btn-secondary">Back to Quiz</a>
                    <a href="questions.php" class="btn btn-secondary">All Questions</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
