<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h2>Smart Quiz</h2>
        <p>Student Portal</p>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="quiz_search.php" class="<?php echo $current_page === 'quiz_search.php' ? 'active' : ''; ?>">Take Quiz</a></li>
        <li><a href="performance.php" class="<?php echo $current_page === 'performance.php' ? 'active' : ''; ?>">My Performance</a></li>
    </ul>
</aside>
