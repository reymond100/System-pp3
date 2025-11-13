<?php
// login.php - STAFF & ADMIN LOGIN
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $login_type = $_POST['login_type'] ?? 'staff'; // Default to staff
    
    try {
        if ($login_type === 'admin') {
            // Admin login - check hardcoded accounts
            $admin_accounts = [
                'admin@coffeeshop.com' => [
                    'password' => 'admin123',
                    'name' => 'System Admin',
                    'role' => 'admin'
                ]
            ];
            
            if (isset($admin_accounts[$email])) {
                $account = $admin_accounts[$email];
                
                if ($password === $account['password']) {
                    startAdminSession();
                    $_SESSION['user_id'] = 1; // Use actual admin ID
                    $_SESSION['user_name'] = $account['name'];
                    $_SESSION['user_role'] = $account['role'];
                    $_SESSION['user_email'] = $email;
                    header('Location: admin_dashboard.php');
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "Invalid email for admin login!";
            }
            
        } else {
            // Staff login - check database
            $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'staff' AND is_active = 1");
            $stmt->execute([$email]);
            $staff = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($staff) {
                // Verify password
                if (password_verify($password, $staff['password'])) {
                    startStaffSession();
                    $_SESSION['user_id'] = $staff['id'];
                    $_SESSION['user_name'] = $staff['name'];
                    $_SESSION['user_role'] = $staff['role'];
                    $_SESSION['user_email'] = $staff['email'];
                    header('Location: staff_dashboard.php');
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "Invalid email or account not found!";
            }
        }
    } catch (Exception $e) {
        $error = "Login error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mons Staff</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #8B4513, #D2691E); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.2); width: 100%; max-width: 400px; }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { color: #8B4513; font-size: 2em; margin-bottom: 10px; }
        .login-type-selector { display: flex; gap: 10px; margin-bottom: 20px; }
        .login-type-btn { flex: 1; padding: 12px; border: 2px solid #ddd; background: white; border-radius: 8px; cursor: pointer; font-weight: bold; transition: all 0.3s ease; }
        .login-type-btn.active { background: #8B4513; color: white; border-color: #8B4513; }
        .login-type-btn.staff.active { background: #2E8B57; border-color: #2E8B57; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #8B4513; font-weight: bold; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 1em; }
        .login-btn { background: #8B4513; color: white; border: none; padding: 15px; border-radius: 25px; cursor: pointer; font-size: 1.1em; width: 100%; }
        .login-btn.staff { background: #2E8B57; }
        .error-message { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .demo-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 20px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>☕Mons Coffeeshop</h1>
            <p>Staff & Admin Login</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="login-type-selector">
                <button type="button" class="login-type-btn staff active" onclick="setLoginType('staff')">👨‍💼 Staff</button>
                <button type="button" class="login-type-btn" onclick="setLoginType('admin')">👑 Admin</button>
            </div>
            
            <input type="hidden" name="login_type" id="login_type" value="staff">
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>
            
            <button type="submit" class="login-btn staff" id="login_btn">Staff Login</button>
        </form>


    <script>
        function setLoginType(type) {
            document.getElementById('login_type').value = type;
            
            // Update button styles
            document.querySelectorAll('.login-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update login button
            const loginBtn = document.getElementById('login_btn');
            if (type === 'staff') {
                loginBtn.textContent = 'Staff Login';
                loginBtn.className = 'login-btn staff';
            } else {
                loginBtn.textContent = 'Admin Login';
                loginBtn.className = 'login-btn';
            }
        }
    </script>
</body>
</html>