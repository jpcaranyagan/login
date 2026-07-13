<?php
require_once 'config.php';
requireAdmin();

$error = '';
$success = '';
$user_id = intval($_GET['id'] ?? 0);

if (!$user_id) {
    header('Location: admin_dashboard.php');
    exit();
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT id, username, user_level, restrictions, status FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $conn->close();
    header('Location: admin_dashboard.php');
    exit();
}

$user = $result->fetch_assoc();
$username = $user['username'];
$user_level = $user['user_level'];
$restrictions = json_decode($user['restrictions'], true);
$status = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $user_level = $_POST['user_level'] ?? 'regular';
    $status = $_POST['status'] ?? 'active';
    $restrictions = [
        'add' => isset($_POST['restriction_add']),
        'edit' => isset($_POST['restriction_edit']),
        'view' => isset($_POST['restriction_view'])
    ];
    
    // Validation
    if (empty($username)) {
        $error = 'Username cannot be empty.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } else {
        // Check if username is taken by another user
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $checkStmt->bind_param("si", $username, $user_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $error = 'Username already exists. Please choose another.';
        } else {
            $restrictions_json = json_encode($restrictions);
            $updateStmt = $conn->prepare("UPDATE users SET username = ?, user_level = ?, restrictions = ?, status = ? WHERE id = ?");
            $updateStmt->bind_param("ssssi", $username, $user_level, $restrictions_json, $status, $user_id);
            
            if ($updateStmt->execute()) {
                $success = 'User updated successfully!';
            } else {
                $error = 'Update failed. Please try again.';
            }
            
            $updateStmt->close();
        }
        
        $checkStmt->close();
    }
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Edit User</h1>
            <a href="admin_dashboard.php" class="btn btn-secondary">Back to Admin Dashboard</a>
        </div>
        
        <div class="card">
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="admin_edit_user.php?id=<?php echo $user_id; ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="user_level">User Level</label>
                    <select id="user_level" name="user_level" required>
                        <option value="regular" <?php echo $user_level === 'regular' ? 'selected' : ''; ?>>Regular User</option>
                        <option value="admin" <?php echo $user_level === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Restrictions</label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="restriction_add" <?php echo ($restrictions['add'] ?? false) ? 'checked' : ''; ?>>
                            Add
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="restriction_edit" <?php echo ($restrictions['edit'] ?? false) ? 'checked' : ''; ?>>
                            Edit
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="restriction_view" <?php echo ($restrictions['view'] ?? false) ? 'checked' : ''; ?>>
                            View
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Update User</button>
            </form>
        </div>
    </div>
</body>
</html>

