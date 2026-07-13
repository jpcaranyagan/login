<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, password, user_level, restrictions, status, failed_attempts, locked_until FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Check if account is locked
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $error = 'Account is locked. Please contact administrator.';
            } elseif ($user['status'] === 'inactive') {
                $error = 'Account is deactivated. Please contact administrator.';
            } else {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Successful login - reset failed attempts
                    $updateStmt = $conn->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
                    $updateStmt->bind_param("i", $user['id']);
                    $updateStmt->execute();
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_level'] = $user['user_level'];
                    $_SESSION['restrictions'] = json_decode($user['restrictions'], true);
                    $_SESSION['last_activity'] = time();
                    
                    // Redirect based on user level
                    if ($user['user_level'] === 'admin') {
                        header('Location: admin_dashboard.php');
                    } else {
                        header('Location: dashboard.php');
                    }
                    exit();
                } else {
                    // Failed login - increment attempts
                    $failed_attempts = $user['failed_attempts'] + 1;
                    $locked_until = null;
                    
                    if ($failed_attempts >= 3) {
                        // Lock account for 30 minutes
                        $locked_until = date('Y-m-d H:i:s', time() + 1800);
                        $error = 'Too many failed attempts. Account locked for 30 minutes.';
                    } else {
                        $remaining = 3 - $failed_attempts;
                        $error = "Invalid username or password. {$remaining} attempt(s) remaining.";
                    }
                    
                    $updateStmt = $conn->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?");
                    $updateStmt->bind_param("isi", $failed_attempts, $locked_until, $user['id']);
                    $updateStmt->execute();
                }
            }
        } else {
            $error = 'Invalid username or password.';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="login-box">
            <h2>IAS102</h2>
            <h2>Login System</h2>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <div class="login-footer">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
            </div>
        </div>
    </div>
</body>
</html>

