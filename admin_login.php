<?php
// admin_login.php - ADMIN LOGIN ONLY
require_once 'config.php';

// If already logged in as admin, redirect to admin dashboard
if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $admin_accounts = [
        'admin@coffeeshop.com' => [
            'password' => 'admin123',
            'name' => 'System Admin'
        ]
    ];
    
    if (isset($admin_accounts[$email])) {
        $account = $admin_accounts[$email];
        
        if ($password === $account['password']) {
            $_SESSION['user_id'] = 1000; // Admin ID
            $_SESSION['user_name'] = $account['name'];
            $_SESSION['user_role'] = 'admin';
            $_SESSION['user_email'] = $email;
            
            header('Location: admin_dashboard.php');
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Invalid admin email!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - ☕Mons Coffeeshop</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #8B4513, #D2691E); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.2); width: 100%; max-width: 400px; }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { color: #8B4513; font-size: 2em; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #8B4513; font-weight: bold; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 1em; }
        .login-btn { background: #8B4513; color: white; border: none; padding: 15px; border-radius: 25px; cursor: pointer; font-size: 1.1em; width: 100%; }
        .error-message { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .demo-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 20px; font-size: 0.9em; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #8B4513; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>👑 Admin Login</h1>
            <p>Access admin dashboard</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Admin Email:</label>
                <input type="email" id="email" name="email" placeholder="admin@coffeeshop.com" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>
            
            <button type="submit" class="login-btn">Admin Login</button>
        </form>

        <div class="demo-info">
            <strong>Demo Admin Account:</strong><br>
            Email: admin@coffeeshop.com<br>
            Password: admin123
        </div>

        <div class="back-link">
            <a href="index.php">← Back to Main Site</a>
        </div>
    </div>
</body>
</html>