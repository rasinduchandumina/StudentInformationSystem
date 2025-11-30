<?php
// Password Hash Generator
// Use this to generate password hashes for testing

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (!empty($password)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; background: #1e1e1e; color: #d4d4d4; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; background: #252526; padding: 30px; border-radius: 8px; }
        h1 { color: #4ec9b0; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 10px; color: #569cd6; font-weight: bold; }
        input { width: 100%; padding: 12px; background: #1e1e1e; border: 1px solid #3e3e42; border-radius: 4px; color: #d4d4d4; font-size: 14px; }
        button { background: #4ec9b0; color: #000; padding: 12px 30px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 14px; }
        button:hover { background: #6fd3b9; }
        .result { background: #1e1e1e; padding: 20px; border-radius: 8px; margin-top: 30px; border: 1px solid #3e3e42; }
        .hash { color: #ce9178; word-break: break-all; font-size: 12px; line-height: 1.6; }
        .info { background: #264f78; padding: 15px; border-radius: 6px; margin-top: 20px; border-left: 4px solid #569cd6; }
        .back { color: #569cd6; text-decoration: none; display: inline-block; margin-top: 20px; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Password Hash Generator</h1>
        
        <form method="POST">
            <div class="form-group">
                <label>Enter Password:</label>
                <input type="text" name="password" placeholder="e.g., password123" required>
            </div>
            
            <button type="submit">Generate Hash</button>
        </form>
        
        <?php if (isset($hash)): ?>
            <div class="result">
                <h3 style="color: #569cd6; margin-bottom: 15px;">Generated Hash:</h3>
                <div class="hash"><?php echo $hash; ?></div>
                
                <div class="info" style="margin-top: 20px;">
                    <strong>How to use:</strong><br>
                    1. Copy the hash above<br>
                    2. Open phpMyAdmin<br>
                    3. Go to simple_sis database → users table<br>
                    4. Insert or update the password field with this hash<br>
                    5. Now you can login with the original password: <code><?php echo htmlspecialchars($password); ?></code>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="info">
            <strong>💡 Quick Test:</strong><br>
            Try generating hash for: <code>password123</code><br>
            This is the password used for all test accounts.
        </div>
        
        <a href="index.php" class="back">← Back to Login</a> | 
        <a href="debug.php" class="back">Debug Page</a>
    </div>
</body>
</html>