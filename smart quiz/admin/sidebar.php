<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h2>Smart Quiz</h2>
        <p>Admin Panel</p>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="quizzes.php" class="<?php echo $current_page === 'quizzes.php' ? 'active' : ''; ?>">Quiz Management</a></li>
        <li><a href="questions.php" class="<?php echo $current_page === 'questions.php' ? 'active' : ''; ?>">Question Management</a></li>
        <li><a href="students.php" class="<?php echo $current_page === 'students.php' ? 'active' : ''; ?>">Student Management</a></li>
        <li><a href="statistics.php" class="<?php echo $current_page === 'statistics.php' ? 'active' : ''; ?>">Statistics</a></li>
    </ul>
</aside>
