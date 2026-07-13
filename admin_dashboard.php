<?php
require_once 'config.php';
requireAdmin();

$message = '';
$message_type = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);
    
    $conn = getDBConnection();
    
    switch ($action) {
        case 'activate':
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $message = 'User activated successfully.';
                $message_type = 'success';
            }
            $stmt->close();
            break;
            
        case 'deactivate':
            $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $message = 'User deactivated successfully.';
                $message_type = 'success';
            }
            $stmt->close();
            break;
            
        case 'unlock':
            $stmt = $conn->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $message = 'User unlocked successfully.';
                $message_type = 'success';
            }
            $stmt->close();
            break;
            
        case 'reset_password':
            $new_password = $_POST['new_password'] ?? '';
            if (validatePassword($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $user_id);
                if ($stmt->execute()) {
                    $message = 'Password reset successfully.';
                    $message_type = 'success';
                }
                $stmt->close();
            } else {
                $message = 'Password does not meet requirements.';
                $message_type = 'error';
            }
            break;
            
        case 'delete':
            if ($user_id != $_SESSION['user_id']) {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    $message = 'User deleted successfully.';
                    $message_type = 'success';
                }
                $stmt->close();
            } else {
                $message = 'You cannot delete your own account.';
                $message_type = 'error';
            }
            break;
    }
    
    $conn->close();
}

function validatePassword($password) {
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}

// Get all users
$conn = getDBConnection();
$result = $conn->query("SELECT id, username, user_level, restrictions, status, failed_attempts, locked_until, created_at FROM users ORDER BY created_at DESC");
$users = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - User Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Admin Dashboard - User Management</h1>
            <div>
                <a href="employees.php" class="btn btn-primary">Employees</a>
                <a href="admin_register.php" class="btn btn-primary">Register New User</a>
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>All Users</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>User Level</th>
                            <th>Restrictions</th>
                            <th>Status</th>
                            <th>Failed Attempts</th>
                            <th>Locked Until</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo ucfirst($user['user_level']); ?></td>
                                <td>
                                    <?php
                                    $restrictions = json_decode($user['restrictions'], true);
                                    $restriction_list = [];
                                    if ($restrictions['add'] ?? false) $restriction_list[] = 'Add';
                                    if ($restrictions['edit'] ?? false) $restriction_list[] = 'Edit';
                                    if ($restrictions['view'] ?? false) $restriction_list[] = 'View';
                                    echo implode(', ', $restriction_list) ?: 'None';
                                    ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['failed_attempts']; ?></td>
                                <td>
                                    <?php
                                    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                                        echo date('Y-m-d H:i:s', strtotime($user['locked_until']));
                                    } else {
                                        echo 'Not locked';
                                    }
                                    ?>
                                </td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="admin_edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                        
                                        <?php if ($user['status'] === 'active'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="deactivate">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Deactivate this user?')">Deactivate</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Activate</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['locked_until'] && strtotime($user['locked_until']) > time()): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="unlock">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-info" onclick="return confirm('Unlock this user?')">Unlock</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <button type="button" class="btn btn-sm btn-secondary" onclick="showResetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>')">Reset Password</button>
                                        
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeResetPassword()">&times;</span>
            <h2>Reset Password</h2>
            <form method="POST" id="resetPasswordForm">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                
                <div class="form-group">
                    <label>User: <strong id="reset_username"></strong></label>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required onkeyup="checkPasswordStrength()">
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
                
                <button type="submit" class="btn btn-primary">Reset Password</button>
                <button type="button" class="btn btn-secondary" onclick="closeResetPassword()">Cancel</button>
            </form>
        </div>
    </div>
    
    <script src="password-strength.js"></script>
    <script>
        function showResetPassword(userId, username) {
            document.getElementById('reset_user_id').value = userId;
            document.getElementById('reset_username').textContent = username;
            document.getElementById('resetPasswordModal').style.display = 'block';
        }
        
        function closeResetPassword() {
            document.getElementById('resetPasswordModal').style.display = 'none';
            document.getElementById('resetPasswordForm').reset();
            document.getElementById('strengthBar').style.width = '0%';
            document.getElementById('strengthText').textContent = '';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('resetPasswordModal');
            if (event.target == modal) {
                closeResetPassword();
            }
        }
    </script>
</body>
</html>

