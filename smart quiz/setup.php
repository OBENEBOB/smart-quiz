<?php
/**
 * Smart Quiz Generator - Auto Setup Installer
 * This file automatically creates the database, tables, and default admin account
 */

// Check if already installed
if (file_exists('installed.flag')) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Connect to MySQL server (no database selected yet)
        $conn = new mysqli('localhost', 'root', '');
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        // Create database
        $db_name = 'smart_quiz_db';
        $sql = "CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating database: " . $conn->error);
        }
        
        // Select the database
        $conn->select_db($db_name);
        
        // Create admins table
        $sql = "CREATE TABLE IF NOT EXISTS `admins` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating admins table: " . $conn->error);
        }
        
        // Create users (students) table
        $sql = "CREATE TABLE IF NOT EXISTS `users` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(100) NOT NULL UNIQUE,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `full_name` VARCHAR(150) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating users table: " . $conn->error);
        }
        
        // Create quizzes table
        $sql = "CREATE TABLE IF NOT EXISTS `quizzes` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(200) NOT NULL,
            `topic` VARCHAR(100) NOT NULL,
            `category` VARCHAR(100) NOT NULL,
            `difficulty` ENUM('Easy', 'Medium', 'Hard') NOT NULL,
            `genre` ENUM('Practice', 'Exam', 'Adaptive') NOT NULL,
            `description` TEXT,
            `created_by` INT(11) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating quizzes table: " . $conn->error);
        }
        
        // Create questions table
        $sql = "CREATE TABLE IF NOT EXISTS `questions` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `quiz_id` INT(11) NOT NULL,
            `question_text` TEXT NOT NULL,
            `correct_answer` INT(11) NOT NULL,
            `explanation` TEXT,
            `points` INT(11) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating questions table: " . $conn->error);
        }
        
        // Create options table
        $sql = "CREATE TABLE IF NOT EXISTS `options` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `question_id` INT(11) NOT NULL,
            `option_text` TEXT NOT NULL,
            `option_number` INT(11) NOT NULL,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating options table: " . $conn->error);
        }
        
        // Create quiz_attempts table
        $sql = "CREATE TABLE IF NOT EXISTS `quiz_attempts` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NOT NULL,
            `quiz_id` INT(11) NOT NULL,
            `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `completed_at` TIMESTAMP NULL,
            `time_taken` INT(11) DEFAULT NULL,
            `status` ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating quiz_attempts table: " . $conn->error);
        }
        
        // Create quiz_results table
        $sql = "CREATE TABLE IF NOT EXISTS `quiz_results` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `attempt_id` INT(11) NOT NULL,
            `question_id` INT(11) NOT NULL,
            `selected_option` INT(11) NOT NULL,
            `is_correct` TINYINT(1) NOT NULL,
            `answered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating quiz_results table: " . $conn->error);
        }
        
        // Create performance_stats table
        $sql = "CREATE TABLE IF NOT EXISTS `performance_stats` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NOT NULL,
            `quiz_id` INT(11) NOT NULL,
            `attempt_id` INT(11) NOT NULL,
            `score` DECIMAL(5,2) NOT NULL,
            `total_questions` INT(11) NOT NULL,
            `correct_answers` INT(11) NOT NULL,
            `wrong_answers` INT(11) NOT NULL,
            `topic` VARCHAR(100) NOT NULL,
            `difficulty` VARCHAR(20) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Error creating performance_stats table: " . $conn->error);
        }
        
        // Insert default admin account
        $admin_username = 'Sherinyuy Randy';
        $admin_password = 'Randy237';
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO `admins` (`username`, `password`) VALUES (?, ?)");
        $stmt->bind_param("ss", $admin_username, $hashed_password);
        
        if (!$stmt->execute()) {
            // If admin already exists, update password
            if ($conn->errno == 1062) {
                $stmt = $conn->prepare("UPDATE `admins` SET `password` = ? WHERE `username` = ?");
                $stmt->bind_param("ss", $hashed_password, $admin_username);
                $stmt->execute();
            } else {
                throw new Exception("Error creating admin account: " . $conn->error);
            }
        }
        $stmt->close();
        
        // Create installed.flag file
        file_put_contents('installed.flag', date('Y-m-d H:i:s'));
        
        $conn->close();
        $success = true;
        
        // Redirect to login page after 2 seconds
        header("refresh:2;url=index.php");
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Quiz Generator - Setup</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .setup-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .info-box h3 {
            color: #1976D2;
            margin-bottom: 10px;
        }
        .info-box ul {
            margin-left: 20px;
            color: #555;
        }
        .info-box li {
            margin: 5px 0;
        }
        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #5568d3;
        }
        .credentials {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .credentials h4 {
            color: #856404;
            margin-bottom: 10px;
        }
        .credentials p {
            margin: 5px 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>Smart Quiz Generator</h1>
        <p class="subtitle">Automatic Setup Installer</p>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>Success!</strong> Database and tables created successfully. Default admin account created. Redirecting to login page...
            </div>
            <div class="credentials">
                <h4>Default Admin Credentials:</h4>
                <p><strong>Username:</strong> Sherinyuy Randy</p>
                <p><strong>Password:</strong> Randy237</p>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <h3>Setup Information</h3>
                <ul>
                    <li>Database: smart_quiz_db</li>
                    <li>MySQL Host: localhost</li>
                    <li>MySQL User: root</li>
                    <li>MySQL Password: (empty)</li>
                </ul>
            </div>
            
            <form method="POST">
                <button type="submit" class="btn">Install System</button>
            </form>
            
            <div class="credentials">
                <h4>Default Admin Credentials (will be created):</h4>
                <p><strong>Username:</strong> Sherinyuy Randy</p>
                <p><strong>Password:</strong> Randy237</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
