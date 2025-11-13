<?php
// checkout.php
require_once 'config.php';

if (empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Basic validation
    if (empty($name) || empty($email) || empty($phone)) {
        $error = "Please fill in all required fields!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Create user as customer
            $userStmt = $pdo->prepare("INSERT INTO users (name, email, phone, role) VALUES (?, ?, ?, 'customer')");
            $userStmt->execute([$name, $email, $phone]);
            $user_id = $pdo->lastInsertId();
            
            // Calculate total
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            
            // Create order
            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, special_instructions) VALUES (?, ?, ?)");
            $orderStmt->execute([$user_id, $total, $_POST['instructions'] ?? '']);
            $order_id = $pdo->lastInsertId();
            
            // Create order items
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($_SESSION['cart'] as $product_id => $item) {
                $subtotal = $item['price'] * $item['quantity'];
                $itemStmt->execute([$order_id, $product_id, $item['quantity'], $item['price'], $subtotal]);
            }
            
            // Create payment record
            $paymentStmt = $pdo->prepare("INSERT INTO payments (order_id, amount, payment_method) VALUES (?, ?, ?)");
            $paymentStmt->execute([$order_id, $total, $_POST['payment_method'] ?? 'cash']);
            
            $pdo->commit();
            
            // Clear cart and show success
            $_SESSION['cart'] = [];
            $order_success = true;
            $order_number = $order_id;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error processing order: " . $e->getMessage();
        }
    }
}

// Calculate cart total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ☕Mons Coffee Shop</title>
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
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .header h1 {
            color: #8B4513;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
            font-size: 1.2em;
            margin-bottom: 20px;
        }
        .back-link {
            display: inline-block;
            background: #06a151ff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .back-link:hover {
            background: #00d12dff;
            transform: scale(1.05);
        }
        .checkout-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        @media (max-width: 768px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }
        }
        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .order-summary h2 {
            color: #8B4513;
            margin-bottom: 20px;
            text-align: center;
        }
        .cart-items {
            margin-bottom: 25px;
        }
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background 0.3s ease;
        }
        .cart-item:hover {
            background: #f9f9f9;
        }
        .cart-total {
            text-align: right;
            font-size: 1.4em;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .checkout-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .checkout-form h2 {
            color: #8B4513;
            margin-bottom: 25px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #8B4513;
            font-weight: bold;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #8B4513;
        }
        .submit-btn {
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1.2em;
            font-weight: bold;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        .submit-btn:hover {
            background: linear-gradient(135deg, #D2691E, #8B4513);
            transform: scale(1.02);
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
            border: 1px solid #c3e6cb;
        }
        .success-message h2 {
            color: #155724;
            margin-bottom: 15px;
        }
        .order-number {
            font-size: 2em;
            font-weight: bold;
            color: #8B4513;
            margin: 20px 0;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #f5c6cb;
        }
        .required {
            color: #dc3545;
        }
        .empty-cart {
            text-align: center;
            color: #666;
            padding: 40px;
            font-size: 1.2em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💰 Checkout</h1>
            <p>Complete your coffee order</p>
            <a href="index.php" class="back-link">← Back to Menu</a>
        </div>

        <?php if (isset($order_success) && $order_success): ?>
            <div class="success-message">
                <h2>🎉 Order Placed Successfully!</h2>
                <p>Thank you for your order! We're preparing your coffee.</p>
                <div class="order-number">Order #<?php echo $order_number; ?></div>
                <p>You will receive an email confirmation shortly.</p>
                <a href="index.php" class="submit-btn" style="display: inline-block; width: auto; padding: 12px 30px; margin-top: 20px;">
                    Order More Coffee
                </a>
            </div>
        <?php else: ?>
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="checkout-grid">
                <!-- Order Summary -->
                <div class="order-summary">
                    <h2>📦 Order Summary</h2>
                    <div class="cart-items">
                        <?php if (empty($_SESSION['cart'])): ?>
                            <div class="empty-cart">Your cart is empty</div>
                        <?php else: ?>
                            <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                            <div class="cart-item">
                                <span>
                                    <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                    <small>Quantity: <?php echo $item['quantity']; ?></small>
                                </span>
                                <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($_SESSION['cart'])): ?>
                    <div class="cart-total">
                        Total: $<?php echo number_format($total, 2); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Checkout Form -->
                <div class="checkout-form">
                    <h2>👤 Customer Information</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">Full Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                   placeholder="Enter your full name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                   placeholder="Enter your email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                                   placeholder="Enter your phone number" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method" required>
                                <option value="cash" <?php echo ($_POST['payment_method'] ?? '') == 'cash' ? 'selected' : ''; ?>>💵 Cash</option>
                                <option value="card" <?php echo ($_POST['payment_method'] ?? '') == 'card' ? 'selected' : ''; ?>>💳 Credit Card</option>
                                <option value="online" <?php echo ($_POST['payment_method'] ?? '') == 'online' ? 'selected' : ''; ?>>🌐 Online Payment</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="instructions">Special Instructions (Optional)</label>
                            <textarea id="instructions" name="instructions" 
                                      placeholder="Any special requests for your order..."
                                      rows="4"><?php echo htmlspecialchars($_POST['instructions'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            ✅ Place Order - $<?php echo number_format($total, 2); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>