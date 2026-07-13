<?php
require_once 'config.php';
requireLogin();

$message = '';
$message_type = '';

function validatePasswordDashboard($password) {
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $new_username = trim($_POST['new_username'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $current_password = $_POST['current_password'] ?? '';

    if (empty($current_password)) {
        $message = 'Please enter your current password to make changes.';
        $message_type = 'error';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT username, password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($current_password, $user['password'])) {
            $message = 'Current password is incorrect.';
            $message_type = 'error';
        } else {
            $updates = [];
            $params = [];
            $types = '';

            // Handle username change
            if (!empty($new_username) && $new_username !== $user['username']) {
                if (strlen($new_username) < 3) {
                    $message = 'Username must be at least 3 characters.';
                    $message_type = 'error';
                } else {
                    $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $check->bind_param("si", $new_username, $_SESSION['user_id']);
                    $check->execute();
                    $exists = $check->get_result()->num_rows > 0;
                    $check->close();

                    if ($exists) {
                        $message = 'Username already taken.';
                        $message_type = 'error';
                    } else {
                        $updates[] = "username = ?";
                        $params[] = $new_username;
                        $types .= 's';
                    }
                }
            }

            // Handle password change
            if (empty($message) && !empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    $message = 'New passwords do not match.';
                    $message_type = 'error';
                } elseif (!validatePasswordDashboard($new_password)) {
                    $message = 'Password must be 8+ chars with upper, lower, number, and special.';
                    $message_type = 'error';
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $updates[] = "password = ?";
                    $params[] = $hashed;
                    $types .= 's';
                }
            }

            if (empty($message)) {
                if (empty($updates)) {
                    $message = 'No changes to update.';
                    $message_type = 'info';
                } else {
                    $types .= 'i';
                    $params[] = $_SESSION['user_id'];
                    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
                    $updateStmt = $conn->prepare($sql);
                    $updateStmt->bind_param($types, ...$params);
                    if ($updateStmt->execute()) {
                        if (!empty($new_username) && $new_username !== $user['username']) {
                            $_SESSION['username'] = $new_username;
                        }
                        $message = 'Profile updated successfully.';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to update profile. Please try again.';
                        $message_type = 'error';
                    }
                    $updateStmt->close();
                }
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'info' ? 'success' : $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="dashboard-content">
            <div class="card">
                <h2>User Information</h2>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                <p><strong>User Level:</strong> <?php echo ucfirst($_SESSION['user_level']); ?></p>
                <p><strong>Restrictions:</strong></p>
                <ul>
                    <?php
                    $restrictions = $_SESSION['restrictions'] ?? [];
                    foreach (['add', 'edit', 'view'] as $restriction) {
                        $allowed = $restrictions[$restriction] ?? false;
                        echo '<li>' . ucfirst($restriction) . ': ' . ($allowed ? 'Allowed' : 'Not Allowed') . '</li>';
                    }
                    ?>
                </ul>
            </div>

            <?php if (!isAdmin()): ?>
                <div class="card">
                    <h2>Update Profile</h2>
                    <form method="POST" class="form-grid">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-group">
                            <label for="new_username">New Username</label>
                            <input type="text" id="new_username" name="new_username" placeholder="Keep blank to retain current" value="">
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password">
                        </div>

                        <div class="form-group">
                            <label for="current_password">Current Password <span style="color: var(--danger-color);">*</span></label>
                            <input type="password" id="current_password" name="current_password" required placeholder="Required to save changes">
                        </div>

                        <div style="grid-column: 1 / -1; display: flex; gap: 12px; flex-wrap: wrap; justify-content: flex-end;">
                            <button type="reset" class="btn btn-secondary btn-sm" style="width: auto;">Clear</button>
                            <button type="submit" class="btn btn-primary" style="width: auto; min-width: 180px;">Save Changes</button>
                        </div>
                    </form>
                    <p style="margin-top: 12px; color: var(--light-text); font-size: 13px;">Password must have 8+ characters with uppercase, lowercase, number, and special character.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isAdmin()): ?>
                <div class="card">
                    <h2>Admin Panel</h2>
                    <p>You have administrator privileges.</p>
                    <a href="admin_dashboard.php" class="btn btn-primary">Go to Admin Dashboard</a>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>Employees</h2>
                <p>View company employees. Admins or users with granted access can add or edit.</p>
                <a href="employees.php" class="btn btn-primary">Go to Employees</a>
            </div>
        </div>
    </div>
</body>
</html>

