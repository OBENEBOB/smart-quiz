<?php
/**
 * Smart Quiz Generator - Main Entry Point
 * Handles routing and login page
 */

// Check if system is installed
if (!file_exists('installed.flag')) {
    header('Location: setup.php');
    exit;
}

require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';
$login_type = 'student'; // Default to student login

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_type = $_POST['login_type'] ?? 'student';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        if ($login_type === 'admin') {
            // Admin login
            $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    header('Location: admin/dashboard.php');
                    exit;
                } else {
                    $error = 'Invalid username or password';
                }
            } else {
                $error = 'Invalid username or password';
            }
            $stmt->close();
        } else {
            // Student login
            $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    header('Location: student/dashboard.php');
                    exit;
                } else {
                    $error = 'Invalid username or password';
                }
            } else {
                $error = 'Invalid username or password';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Quiz Generator - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1>Smart Quiz Generator</h1>
            <p class="subtitle">Login to continue</p>
            
            <div class="login-tabs">
                <button class="tab-btn <?php echo $login_type === 'student' ? 'active' : ''; ?>" onclick="switchTab('student')">Student</button>
                <button class="tab-btn <?php echo $login_type === 'admin' ? 'active' : ''; ?>" onclick="switchTab('admin')">Admin</button>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <input type="hidden" name="login_type" id="login_type" value="<?php echo $login_type; ?>">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <?php if ($login_type === 'student'): ?>
                <p class="register-link">Don't have an account? <a href="student/register.php">Register here</a></p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function switchTab(type) {
            document.getElementById('login_type').value = type;
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
