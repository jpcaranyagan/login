<?php
require_once 'config.php';
requireAdmin();

$error = '';
$success = '';
$username = '';
$user_level = 'regular';
$restrictions = ['add' => false, 'edit' => false, 'view' => true];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_level = $_POST['user_level'] ?? 'regular';
    $restrictions = [
        'add' => isset($_POST['restriction_add']),
        'edit' => isset($_POST['restriction_edit']),
        'view' => isset($_POST['restriction_view'])
    ];
    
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
                $success = 'User registered successfully!';
                $username = '';
                $user_level = 'regular';
                $restrictions = ['add' => false, 'edit' => false, 'view' => true];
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
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New User - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Register New User</h1>
                <p style="margin-top: 8px; color: var(--light-text); font-size: 14px;"></p>
            </div>
            <a href="admin_dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <strong>✅ Success:</strong> <?php echo htmlspecialchars($success); ?>
                    <a href="admin_register.php" style="margin-left: 10px; color: inherit; text-decoration: underline;">Register Another</a>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="admin_register.php" id="registerForm">
                <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
                    <!-- Username Section -->
                    <div class="form-section">
                        <h3 style="margin-bottom: 16px; color: var(--primary-color); font-size: 18px; display: flex; align-items: center; gap: 8px;">
                            <span>👤</span> Account Information
                        </h3>
                        <div class="form-group">
                            <label for="username">Username <span style="color: var(--danger-color);">*</span></label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required autofocus placeholder="Enter username (min. 3 characters)">
                            <small style="color: var(--light-text); font-size: 12px; margin-top: 4px; display: block;">Username must be at least 3 characters long</small>
                        </div>
                    </div>
                    
                    <!-- Password Section -->
                    <div class="form-section">
                        <h3 style="margin-bottom: 16px; color: var(--primary-color); font-size: 18px; display: flex; align-items: center; gap: 8px;">
                            <span>🔒</span> Password Security
                        </h3>
                        <div class="form-group">
                            <label for="password">Password <span style="color: var(--danger-color);">*</span></label>
                            <input type="password" id="password" name="password" required onkeyup="checkPasswordStrength()" placeholder="Enter secure password">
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
                            <label for="confirm_password">Confirm Password <span style="color: var(--danger-color);">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password to confirm">
                        </div>
                    </div>
                    
                    <!-- User Level & Permissions Section -->
                    <div class="form-section">
                        <h3 style="margin-bottom: 16px; color: var(--primary-color); font-size: 18px; display: flex; align-items: center; gap: 8px;">
                            <span>⚙️</span> User Level & Permissions
                        </h3>
                        <div class="form-group">
                            <label for="user_level">User Level <span style="color: var(--danger-color);">*</span></label>
                            <select id="user_level" name="user_level" required style="cursor: pointer;">
                                <option value="regular" <?php echo $user_level === 'regular' ? 'selected' : ''; ?>>👤 Regular User</option>
                                <option value="admin" <?php echo $user_level === 'admin' ? 'selected' : ''; ?>>👑 Administrator</option>
                            </select>
                            <small style="color: var(--light-text); font-size: 12px; margin-top: 4px; display: block;">
                                <strong>Regular User:</strong> Limited access based on restrictions<br>
                                <strong>Administrator:</strong> Full system access
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>Access Restrictions</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="restriction_add" <?php echo $restrictions['add'] ? 'checked' : ''; ?>>
                                    <span style="font-weight: 600;">➕ Add</span>
                                    <small style="display: block; color: var(--light-text); font-size: 11px; margin-top: 2px;">Create new records</small>
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="restriction_edit" <?php echo $restrictions['edit'] ? 'checked' : ''; ?>>
                                    <span style="font-weight: 600;">✏️ Edit</span>
                                    <small style="display: block; color: var(--light-text); font-size: 11px; margin-top: 2px;">Modify existing records</small>
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="restriction_view" <?php echo $restrictions['view'] ? 'checked' : ''; ?> checked>
                                    <span style="font-weight: 600;">👁️ View</span>
                                    <small style="display: block; color: var(--light-text); font-size: 11px; margin-top: 2px;">View records (always enabled)</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 32px; padding-top: 24px; border-top: 2px solid var(--border-color); display: flex; gap: 12px; justify-content: flex-end;">
                    <a href="admin_dashboard.php" class="btn btn-secondary" style="width: auto;">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="width: auto; min-width: 160px;">
                        <span style="display: inline-block; margin-right: 8px;">✨</span> Register User
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="password-strength.js"></script>
</body>
</html>
