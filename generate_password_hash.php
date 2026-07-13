<?php
/**
 * Password Hash Generator Utility
 * Use this to generate password hashes for the admin account or other users
 */

$password = '';
$hash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    if (empty($password)) {
        $error = 'Please enter a password.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="login-box">
            <h2>Password Hash Generator</h2>
            <p style="margin-bottom: 20px; color: #666;">Use this tool to generate password hashes for database insertion.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="generate_password_hash.php">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" value="<?php echo htmlspecialchars($password); ?>" required autofocus>
                </div>
                
                <button type="submit" class="btn btn-primary">Generate Hash</button>
            </form>
            
            <?php if ($hash): ?>
                <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                    <h3 style="margin-bottom: 10px; color: #667eea;">Generated Hash:</h3>
                    <div style="background: white; padding: 15px; border-radius: 5px; word-break: break-all; font-family: monospace; border: 2px solid #667eea;">
                        <?php echo htmlspecialchars($hash); ?>
                    </div>
                    <p style="margin-top: 15px; font-size: 14px; color: #666;">
                        Copy this hash and use it in your database UPDATE query:
                        <br><code style="background: #e9ecef; padding: 5px; border-radius: 3px; display: inline-block; margin-top: 5px;">
                            UPDATE users SET password = '<?php echo htmlspecialchars($hash); ?>' WHERE username = 'admin';
                        </code>
                    </p>
                </div>
            <?php endif; ?>
            
            <div class="login-footer">
                <p><a href="login.php">Back to Login</a></p>
            </div>
        </div>
    </div>
</body>
</html>

