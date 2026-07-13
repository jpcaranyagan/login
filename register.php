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
$success = '';
$username = '';
// Public registration is always regular user only
$user_level = 'regular';
$restrictions = ['add' => false, 'edit' => false, 'view' => true];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    // Force regular user level for public registration
    $user_level = 'regular';
    // Default restrictions for regular users
    $restrictions = ['add' => false, 'edit' => false, 'view' => true];
    
    // Validation
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!validatePassword($password)) {
        $error = 'Password does not meet requirements.';
    } else {
        $conn = getDBConnection();
        
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username already exists. Please choose another.';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $restrictions_json = json_encode($restrictions);
            
            $insertStmt = $conn->prepare("INSERT INTO users (username, password, user_level, restrictions) VALUES (?, ?, ?, ?)");
            $insertStmt->bind_param("ssss", $username, $hashed_password, $user_level, $restrictions_json);
            
            if ($insertStmt->execute()) {
                $success = 'Registration successful! You can now <a href="login.php">login</a>.';
                $username = '';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            
            $insertStmt->close();
        }
        
        $stmt->close();
        $conn->close();
    }
}

function validatePassword($password) {
    // Minimum 8 characters
    if (strlen($password) < 8) return false;
    
    // At least one uppercase letter
    if (!preg_match('/[A-Z]/', $password)) return false;
    
    // At least one lowercase letter
    if (!preg_match('/[a-z]/', $password)) return false;
    
    // At least one number
    if (!preg_match('/[0-9]/', $password)) return false;
    
    // At least one special character
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    
    return true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="login-box">
            <h2>Register New User</h2>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="register.php" id="registerForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required onkeyup="checkPasswordStrength()">
                    <div id="passwordStrength" class="password-strength">
                        <div class="strength-bar">
                            <div id="strengthBar" class="strength-fill"></div>
                        </div>
                        <div id="strengthText" class="strength-text"></div>
                        <ul id="passwordRequirements" class="password-requirements">
                            <li id="req-length">Minimum 8 characters</li>
                            <li id="req-upper">At least one uppercase letter</li>
                            <li id="req-lower">At least one lowercase letter</li>
                            <li id="req-number">At least one number</li>
                            <li id="req-special">At least one special character</li>
                        </ul>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="alert alert-success" style="margin-top: 20px; margin-bottom: 20px; padding: 12px;">
                    <small style="font-size: 13px;">📝 You will be registered as a <strong>Regular User</strong>. Admin accounts can only be created by existing administrators.</small>
                </div>
                
                <button type="submit" class="btn btn-primary">Register</button>
            </form>
            
            <div class="login-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    
    <script src="password-strength.js"></script>
</body>
</html>

