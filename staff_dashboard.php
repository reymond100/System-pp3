<?php
// staff_dashboard.php
require_once 'config.php';

// Force staff session
startStaffSession();

// Check if user is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php');
    exit();
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Handle password change
if ($_POST['action'] ?? '' == 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        // Get current password hash
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->execute([$new_password_hash, $_SESSION['user_id']]);
                    $success = "Password changed successfully!";
                } else {
                    $error = "New password must be at least 6 characters long!";
                }
            } else {
                $error = "New passwords do not match!";
            }
        } else {
            $error = "Current password is incorrect!";
        }
    } catch (Exception $e) {
        $error = "Error changing password: " . $e->getMessage();
    }
}

// Handle adding new orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {
    $customer_name = trim($_POST['customer_name']);
    $items = $_POST['items'] ?? [];
    $special_instructions = trim($_POST['special_instructions'] ?? '');
    
    if (!empty($customer_name) && !empty($items)) {
        try {
            $pdo->beginTransaction();
            
            // Calculate total
            $total = 0;
            $order_items = [];
            foreach ($items as $product_id => $quantity) {
                if ($quantity > 0) {
                    $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch();
                    
                    if ($product) {
                        $subtotal = $product['price'] * $quantity;
                        $total += $subtotal;
                        $order_items[] = [
                            'product_id' => $product_id,
                            'quantity' => $quantity,
                            'price' => $product['price'],
                            'subtotal' => $subtotal
                        ];
                    }
                }
            }
            
            if ($total > 0) {
                // Create customer record
                $userStmt = $pdo->prepare("INSERT INTO users (name, role) VALUES (?, 'customer')");
                $userStmt->execute([$customer_name]);
                $user_id = $pdo->lastInsertId();
                
                // Create order
                $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, special_instructions) VALUES (?, ?, ?)");
                $orderStmt->execute([$user_id, $total, $special_instructions]);
                $order_id = $pdo->lastInsertId();
                
                // Create order items
                $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                foreach ($order_items as $item) {
                    $itemStmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price'], $item['subtotal']]);
                }
                
                // Create payment record
                $paymentStmt = $pdo->prepare("INSERT INTO payments (order_id, amount) VALUES (?, ?)");
                $paymentStmt->execute([$order_id, $total]);
                
                $pdo->commit();
                $success = "Order #$order_id created successfully for $customer_name!";
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error creating order: " . $e->getMessage();
        }
    } else {
        $error = "Please enter customer name and select at least one item!";
    }
}

// Handle order editing - FIXED VERSION
if ($_POST['action'] ?? '' == 'edit_order') {
    $order_id = $_POST['order_id'];
    $customer_name = trim($_POST['customer_name']);
    $items = $_POST['items'] ?? [];
    $special_instructions = trim($_POST['special_instructions'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Get user_id from order first
        $orderStmt = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
        $orderStmt->execute([$order_id]);
        $order = $orderStmt->fetch();
        
        if (!$order) {
            throw new Exception("Order not found!");
        }
        
        // Update customer name
        $userStmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $userStmt->execute([$customer_name, $order['user_id']]);
        
        // Calculate new total and update order items
        $total = 0;
        
        // Delete existing order items
        $deleteStmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $deleteStmt->execute([$order_id]);
        
        // Add new order items
        foreach ($items as $product_id => $quantity) {
            if ($quantity > 0) {
                $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
                if ($product) {
                    $subtotal = $product['price'] * $quantity;
                    $total += $subtotal;
                    
                    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $itemStmt->execute([$order_id, $product_id, $quantity, $product['price'], $subtotal]);
                }
            }
        }
        
        // Update order total and special instructions
        $orderUpdateStmt = $pdo->prepare("UPDATE orders SET total_amount = ?, special_instructions = ? WHERE id = ?");
        $orderUpdateStmt->execute([$total, $special_instructions, $order_id]);
        
        // Update payment amount
        $paymentStmt = $pdo->prepare("UPDATE payments SET amount = ? WHERE order_id = ?");
        $paymentStmt->execute([$total, $order_id]);
        
        $pdo->commit();
        $success = "Order #$order_id updated successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error updating order: " . $e->getMessage();
    }
}

// Handle order status updates - SIMPLIFIED TO PREVENT PRICE RESET
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    // Simply update the status without touching anything else
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $order_id])) {
        $success = "Order status updated to " . ucfirst($status) . "!";
    } else {
        $error = "Error updating order status!";
    }
}

// Handle order cancellation
if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    if ($stmt->execute([$order_id])) {
        $success = "Order cancelled successfully!";
    } else {
        $error = "Error cancelling order!";
    }
}

// Get all products
$products = $pdo->query("SELECT * FROM products WHERE is_available = TRUE ORDER BY category_id, name")->fetchAll();

// Get all orders
$orders = $pdo->query("
    SELECT o.*, u.name as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.order_date DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - ☕Mons Coffeeshop</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        .header h1 {
            color: #2E8B57;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
            font-size: 1.2em;
            margin-bottom: 20px;
        }
        .user-info {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .user-info span {
            color: #333;
            font-weight: bold;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .logout-btn:hover {
            background: #c82333;
            transform: scale(1.05);
        }
        .nav-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .nav-tab {
            background: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            color: #2E8B57;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav-tab:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .nav-tab.active {
            background: #2E8B57;
            color: white;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .card h2 {
            color: #2E8B57;
            margin-bottom: 20px;
            font-size: 1.8em;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2E8B57;
            font-weight: bold;
            font-size: 1.1em;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #2E8B57;
        }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .product-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .product-item:hover {
            border-color: #2E8B57;
            transform: translateY(-2px);
        }
        .product-name {
            font-weight: bold;
            color: #333;
            font-size: 1.1em;
            margin-bottom: 5px;
        }
        .product-price {
            color: #2E8B57;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .submit-btn {
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        .submit-btn:hover {
            background: linear-gradient(135deg, #3CB371, #2E8B57);
            transform: scale(1.02);
        }
        .order-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 5px solid #2E8B57;
            transition: all 0.3s ease;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .order-status {
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-completed { background: #d1edff; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .status-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-preparing { background: #ffc107; color: black; }
        .btn-ready { background: #28a745; color: white; }
        .btn-complete { background: #6c757d; color: white; }
        .btn-receipt { background: #17a2b8; color: white; }
        .btn-cancel { background: #dc3545; color: white; }
        .btn-edit { background: #ffc107; color: black; }
        .status-btn:hover {
            transform: scale(1.05);
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #c3e6cb;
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
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .empty-state .icon {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-content h2 {
            color: #2E8B57;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Password Change Form */
        .password-form {
            max-width: 400px;
            margin: 0 auto;
        }

        /* Receipt Styles */
        .receipt {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 300px;
            margin: 20px auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            font-family: 'Courier New', monospace;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .receipt-header h2 {
            color: #2E8B57;
            margin-bottom: 5px;
            font-size: 1.5em;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #ddd;
        }
        .receipt-total {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 1.1em;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px dashed #333;
        }
        .receipt-footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 0.9em;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt, .receipt * {
                visibility: visible;
            }
            .receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                max-width: 100%;
                box-shadow: none;
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👨‍💼 Staff Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
            <p>Manage customer orders and track order progress</p>
            
            <div class="user-info">
                <span>Staff Account - <?php echo htmlspecialchars($_SESSION['user_email']); ?></span>
                <button type="button" class="logout-btn" onclick="openPasswordModal()">🔒 Change Password</button>
                <a href="?logout=true" class="logout-btn">🚪 Logout Staff</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="success-message">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="switchTab('take-order')">➕ Take New Order</button>
            <button class="nav-tab" onclick="switchTab('view-orders')">📋 Current Orders</button>
            <button class="nav-tab" onclick="switchTab('order-history')">📊 Order History</button>
        </div>

        <!-- Take New Order Tab -->
        <div id="take-order" class="tab-content active">
            <div class="card">
                <h2>Take New Order</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="customer_name">Customer Name *</label>
                        <input type="text" id="customer_name" name="customer_name" placeholder="Enter customer name" required>
                    </div>

                    <h3 style="color: #2E8B57; margin: 25px 0 15px 0; text-align: center;">Select Items</h3>
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
                        <div class="product-item">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                            <div class="form-group">
                                <label>Quantity:</label>
                                <input type="number" name="items[<?php echo $product['id']; ?>]" value="0" min="0" max="10" style="text-align: center;">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-group">
                        <label for="special_instructions">Special Instructions</label>
                        <textarea id="special_instructions" name="special_instructions" placeholder="Any special requests or instructions..." rows="4"></textarea>
                    </div>

                    <button type="submit" name="create_order" value="1" class="submit-btn">✅ Create Order</button>
                </form>
            </div>
        </div>

        <!-- View Current Orders Tab -->
        <div id="view-orders" class="tab-content">
            <div class="card">
                <h2>Current Orders</h2>
                <?php 
                $current_orders = array_filter($orders, function($order) {
                    return $order['status'] !== 'completed' && $order['status'] !== 'cancelled';
                });
                ?>
                
                <?php if (empty($current_orders)): ?>
                    <div class="empty-state">
                        <div class="icon">☕</div>
                        <h3>No Current Orders</h3>
                        <p>All orders are completed or cancelled. New orders will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($current_orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <h3 style="color: #2E8B57; margin-bottom: 8px;">Order #<?php echo $order['id']; ?></h3>
                                <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                <p><strong>Total:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></p>
                                <p><strong>Date:</strong> <?php echo date('M j, g:i A', strtotime($order['order_date'])); ?></p>
                            </div>
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </div>
                        </div>

                        <?php
                        $items_stmt = $pdo->prepare("
                            SELECT oi.*, p.name as product_name 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = ?
                        ");
                        $items_stmt->execute([$order['id']]);
                        $items = $items_stmt->fetchAll();
                        ?>
                        
                        <div style="margin: 15px 0;">
                            <h4 style="color: #333; margin-bottom: 10px;">Order Items:</h4>
                            <?php foreach ($items as $item): ?>
                                <div style="padding: 8px 0; border-bottom: 1px solid #eee;">
                                    <?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($item['product_name']); ?> - ₱<?php echo number_format($item['subtotal'], 2); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($order['special_instructions']): ?>
                            <div style="background: #fff3cd; padding: 12px; border-radius: 6px; margin: 12px 0;">
                                <strong>Special Instructions:</strong><br>
                                <?php echo htmlspecialchars($order['special_instructions']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="action-buttons">
                            <!-- Status Update Forms - Completely separate forms -->
                            <?php if (in_array($order['status'], ['pending', 'confirmed'])): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="status" value="preparing">
                                    <button type="submit" name="update_status" class="status-btn btn-preparing">🔄 Start Preparing</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'preparing'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="status" value="ready">
                                    <button type="submit" name="update_status" class="status-btn btn-ready">✅ Mark Ready</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'ready'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" name="update_status" class="status-btn btn-complete">📦 Complete</button>
                                </form>
                            <?php endif; ?>

                            <button type="button" class="status-btn btn-edit" onclick="openEditOrderModal(<?php echo $order['id']; ?>, '<?php echo addslashes($order['customer_name']); ?>', '<?php echo addslashes($order['special_instructions']); ?>')">
                                ✏️ Edit Order
                            </button>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="cancel_order" class="status-btn btn-cancel" onclick="return confirm('Are you sure you want to cancel this order?')">
                                    ❌ Cancel Order
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order History Tab -->
        <div id="order-history" class="tab-content">
            <div class="card">
                <h2>Order History</h2>
                <?php 
                $completed_orders = array_filter($orders, function($order) {
                    return $order['status'] === 'completed' || $order['status'] === 'cancelled';
                });
                ?>
                
                <?php if (empty($completed_orders)): ?>
                    <div class="empty-state">
                        <div class="icon">📊</div>
                        <h3>No Order History</h3>
                        <p>Completed and cancelled orders will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($completed_orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <h3 style="color: #2E8B57; margin-bottom: 8px;">Order #<?php echo $order['id']; ?></h3>
                                <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                <p><strong>Total:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></p>
                                <p><strong>Date:</strong> <?php echo date('M j, g:i A', strtotime($order['order_date'])); ?></p>
                                <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                            </div>
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </div>
                        </div>

                        <?php
                        $items_stmt = $pdo->prepare("
                            SELECT oi.*, p.name as product_name 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = ?
                        ");
                        $items_stmt->execute([$order['id']]);
                        $items = $items_stmt->fetchAll();
                        ?>
                        
                        <div style="margin: 15px 0;">
                            <h4 style="color: #333; margin-bottom: 10px;">Order Items:</h4>
                            <?php foreach ($items as $item): ?>
                                <div style="padding: 8px 0; border-bottom: 1px solid #eee;">
                                    <?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($item['product_name']); ?> - ₱<?php echo number_format($item['subtotal'], 2); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($order['special_instructions']): ?>
                            <div style="background: #fff3cd; padding: 12px; border-radius: 6px; margin: 12px 0;">
                                <strong>Special Instructions:</strong><br>
                                <?php echo htmlspecialchars($order['special_instructions']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="action-buttons">
                            <button type="button" class="status-btn btn-receipt" onclick="openReceiptModal(<?php echo $order['id']; ?>, '<?php echo addslashes($order['customer_name']); ?>', <?php echo $order['total_amount']; ?>, '<?php echo $order['order_date']; ?>')">
                                🧾 Print Receipt
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Password Change Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <h2>Change Password</h2>
            <form method="POST" class="password-form">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" required>
                    <small style="color: #666;">Must be at least 6 characters long</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="submit-btn">💾 Change Password</button>
                    <button type="button" class="logout-btn" onclick="closePasswordModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Order Modal -->
    <div id="editOrderModal" class="modal">
        <div class="modal-content">
            <h2>Edit Order</h2>
            <form method="POST" id="editOrderForm">
                <input type="hidden" name="action" value="edit_order">
                <input type="hidden" name="order_id" id="edit_order_id">
                
                <div class="form-group">
                    <label>Customer Name *</label>
                    <input type="text" name="customer_name" id="edit_customer_name" required>
                </div>

                <h3 style="color: #2E8B57; margin: 20px 0 15px 0; text-align: center;">Update Items</h3>
                <div class="product-grid" id="edit_product_grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-item">
                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                        <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                        <div class="form-group">
                            <label>Quantity:</label>
                            <input type="number" name="items[<?php echo $product['id']; ?>]" value="0" min="0" max="10" style="text-align: center;" class="edit-quantity" data-product-id="<?php echo $product['id']; ?>">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-group">
                    <label>Special Instructions</label>
                    <textarea name="special_instructions" id="edit_special_instructions" rows="4"></textarea>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="submit-btn">💾 Update Order</button>
                    <button type="button" class="logout-btn" onclick="closeEditOrderModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div id="receiptModal" class="modal">
        <div class="modal-content">
            <h2>Order Receipt</h2>
            <div id="receiptContent">
                <!-- Receipt content will be loaded here -->
            </div>
            <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: center;">
                <button type="button" class="submit-btn" onclick="printReceipt()">🖨️ Print Receipt</button>
                <button type="button" class="logout-btn" onclick="closeReceiptModal()">❌ Close</button>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.nav-tab').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Activate clicked button
            event.target.classList.add('active');
        }

        function openPasswordModal() {
            document.getElementById('passwordModal').style.display = 'flex';
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }

        function openEditOrderModal(orderId, customerName, specialInstructions) {
            document.getElementById('edit_order_id').value = orderId;
            document.getElementById('edit_customer_name').value = customerName;
            document.getElementById('edit_special_instructions').value = specialInstructions;
            
            // Reset all quantities to 0
            document.querySelectorAll('.edit-quantity').forEach(input => {
                input.value = 0;
            });
            
            // Fetch current order items and set quantities
            fetch('get_order_items.php?order_id=' + orderId)
                .then(response => response.json())
                .then(items => {
                    items.forEach(item => {
                        const input = document.querySelector(`.edit-quantity[data-product-id="${item.product_id}"]`);
                        if (input) {
                            input.value = item.quantity;
                        }
                    });
                })
                .catch(error => {
                    console.error('Error fetching order items:', error);
                });
            
            document.getElementById('editOrderModal').style.display = 'flex';
        }

        function closeEditOrderModal() {
            document.getElementById('editOrderModal').style.display = 'none';
        }

        function openReceiptModal(orderId, customerName, totalAmount, orderDate) {
            // Fetch order details for receipt
            fetch('get_order_receipt.php?order_id=' + orderId)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('receiptContent').innerHTML = html;
                    document.getElementById('receiptModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error fetching receipt:', error);
                    document.getElementById('receiptContent').innerHTML = '<p>Error loading receipt</p>';
                });
        }

        function closeReceiptModal() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        function printReceipt() {
            const receiptContent = document.getElementById('receiptContent').innerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Receipt - Order</title>
                    <style>
                        body { 
                            font-family: 'Courier New', monospace; 
                            margin: 0; 
                            padding: 20px;
                            background: white;
                        }
                        .receipt {
                            max-width: 300px;
                            margin: 0 auto;
                        }
                        .receipt-header {
                            text-align: center;
                            border-bottom: 2px dashed #333;
                            padding-bottom: 15px;
                            margin-bottom: 15px;
                        }
                        .receipt-header h2 {
                            color: #2E8B57;
                            margin-bottom: 5px;
                            font-size: 1.5em;
                        }
                        .receipt-item {
                            display: flex;
                            justify-content: space-between;
                            margin-bottom: 8px;
                            padding-bottom: 8px;
                            border-bottom: 1px dashed #ddd;
                        }
                        .receipt-total {
                            display: flex;
                            justify-content: space-between;
                            font-weight: bold;
                            font-size: 1.1em;
                            margin-top: 15px;
                            padding-top: 15px;
                            border-top: 2px dashed #333;
                        }
                        .receipt-footer {
                            text-align: center;
                            margin-top: 20px;
                            color: #666;
                            font-size: 0.9em;
                        }
                        @media print {
                            body { margin: 0; padding: 10px; }
                        }
                    </style>
                </head>
                <body>
                    ${receiptContent}
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(function() {
                                window.close();
                            }, 500);
                        };
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }

        // Close modals when clicking outside
        document.getElementById('passwordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePasswordModal();
            }
        });

        document.getElementById('editOrderModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditOrderModal();
            }
        });

        document.getElementById('receiptModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReceiptModal();
            }
        });
    </script>
</body>
</html>