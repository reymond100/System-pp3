<?php
// index.php - Landing Page
require_once 'config.php';


// index.php - Simple Redirect
header('Location: login.php');
exit();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: Admin/admin_dashboard.php');
    } else {
        header('Location: staff_dashboard.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mons Coffee Shop</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #8B4513, #D2691E);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .landing-container {
            text-align: center;
            color: white;
            max-width: 800px;
        }
        .logo {
            font-size: 4em;
            margin-bottom: 20px;
        }
        .title {
            font-size: 3.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.5em;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        .login-options {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .login-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
            width: 300px;
            transition: transform 0.3s ease;
        }
        .login-card:hover {
            transform: translateY(-5px);
        }
        .login-card.staff {
            border-top: 5px solid #2E8B57;
        }
        .login-card.admin {
            border-top: 5px solid #8B4513;
        }
        .login-icon {
            font-size: 3em;
            margin-bottom: 15px;
        }
        .login-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.5em;
        }
        .login-card p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .login-btn {
            background: #8B4513;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .login-btn.staff {
            background: #2E8B57;
        }
        .login-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .demo-info {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: left;
        }
        .demo-info h4 {
            margin-bottom: 10px;
            font-size: 1.2em;
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="logo">☕</div>
        <h1 class="title">Brew & Bean Coffee Shop</h1>
        <p class="subtitle">Staff Management System</p>
        
        <div class="login-options">
            <div class="login-card staff">
                <div class="login-icon">👨‍💼</div>
                <h3>Staff Login</h3>
                <p>Access the order management system to take customer orders and track order progress.</p>
                <a href="login.php" class="login-btn staff">Staff Login</a>
            </div>
            
            <div class="login-card admin">
                <div class="login-icon">👑</div>
                <h3>Admin Login</h3>
                <p>Access the admin dashboard to view reports, manage products, and monitor business performance.</p>
                <a href="login.php" class="login-btn">Admin Login</a>
            </div>
        </div>

        <div class="demo-info">
            <h4>Demo Login Credentials:</h4>
            <p><strong>Staff:</strong> staff@coffeeshop.com / staff123</p>
            <p><strong>Admin:</strong> admin@coffeeshop.com / admin123</p>
            <p><em>Both accounts use the same login page. The system will automatically redirect you to the appropriate dashboard.</em></p>
        </div>
    </div>
</body>
</html>