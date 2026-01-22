<?php
/**
 * Quiz Search Page
 */

require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

requireStudentLogin();

// Get filter parameters
$topic = $_GET['topic'] ?? '';
$difficulty = $_GET['difficulty'] ?? '';
$genre = $_GET['genre'] ?? '';
$num_questions = isset($_GET['num_questions']) ? intval($_GET['num_questions']) : 0;

// Build query
$quizzes = [];
$sql = "SELECT q.*, COUNT(qu.id) as question_count FROM quizzes q LEFT JOIN questions qu ON q.id = qu.quiz_id WHERE 1=1";
$params = [];
$types = '';

if (!empty($topic)) {
    $sql .= " AND q.topic LIKE ?";
    $params[] = "%$topic%";
    $types .= 's';
}

if (!empty($difficulty)) {
    $sql .= " AND q.difficulty = ?";
    $params[] = $difficulty;
    $types .= 's';
}

if (!empty($genre)) {
    $sql .= " AND q.genre = ?";
    $params[] = $genre;
    $types .= 's';
}

$sql .= " GROUP BY q.id HAVING question_count > 0";

if ($num_questions > 0) {
    $sql .= " AND question_count >= ?";
    $params[] = $num_questions;
    $types .= 'i';
}

$sql .= " ORDER BY q.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

while ($row = $result->fetch_assoc()) {
    $quizzes[] = $row;
}

if (isset($stmt)) {
    $stmt->close();
}

// Get unique topics for filter
$topics = [];
$result = $conn->query("SELECT DISTINCT topic FROM quizzes ORDER BY topic");
while ($row = $result->fetch_assoc()) {
    $topics[] = $row['topic'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz - Smart Quiz Generator</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h2>Take a Quiz</h2>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>
            
            <div class="filters-container">
                <h3>Search Filters</h3>
                <form method="GET">
                    <div class="filters-grid">
                        <div class="form-group">
                            <label for="topic">Topic</label>
                            <input type="text" id="topic" name="topic" value="<?php echo htmlspecialchars($topic); ?>" placeholder="Search by topic">
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty">Difficulty</label>
                            <select id="difficulty" name="difficulty">
                                <option value="">All</option>
                                <option value="Easy" <?php echo $difficulty === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                                <option value="Medium" <?php echo $difficulty === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="Hard" <?php echo $difficulty === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="genre">Genre</label>
                            <select id="genre" name="genre">
                                <option value="">All</option>
                                <option value="Practice" <?php echo $genre === 'Practice' ? 'selected' : ''; ?>>Practice</option>
                                <option value="Exam" <?php echo $genre === 'Exam' ? 'selected' : ''; ?>>Exam</option>
                                <option value="Adaptive" <?php echo $genre === 'Adaptive' ? 'selected' : ''; ?>>Adaptive</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="num_questions">Min Questions</label>
                            <input type="number" id="num_questions" name="num_questions" value="<?php echo $num_questions > 0 ? $num_questions : ''; ?>" min="1" placeholder="Any">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="quiz_search.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Available Quizzes (<?php echo count($quizzes); ?>)</h3>
                </div>
                
                <?php if (empty($quizzes)): ?>
                    <p>No quizzes found matching your criteria.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Topic</th>
                                    <th>Category</th>
                                    <th>Difficulty</th>
                                    <th>Genre</th>
                                    <th>Questions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quizzes as $quiz): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['topic']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['category']); ?></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($quiz['difficulty']); ?></span></td>
                                        <td><?php echo htmlspecialchars($quiz['genre']); ?></td>
                                        <td><?php echo $quiz['question_count']; ?></td>
                                        <td>
                                            <a href="quiz_take.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary btn-sm">Take Quiz</a>
                                        </td>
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
