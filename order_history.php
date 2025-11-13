<?php
// order_history.php
require_once 'config.php';
checkAuth('customer');

$user_id = $_SESSION['user_id'];

// Get user's orders
$stmt = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           p.payment_method,
           p.payment_status
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Get order details for a specific order
$order_details = [];
if (isset($_GET['view_order'])) {
    $order_id = $_GET['view_order'];
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_details = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Order History - Mons</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .order-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .order-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-preparing { background: #d4edda; color: #155724; }
        .status-ready { background: #cce7ff; color: #004085; }
        .status-completed { background: #d1edff; color: #0c5460; }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1>📋 My Order History</h1>
                    <p>View your past coffee orders</p>
                </div>
                <div>
                    <a href="index.php" class="add-to-cart" style="display: inline-block; margin-right: 10px;">← Back to Menu</a>
                    <a href="?logout=true" class="add-to-cart" style="display: inline-block; background: #dc3545;">Logout</a>
                </div>
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-cart" style="text-align: center; padding: 40px;">
                <h3>No orders found</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="checkout-btn" style="display: inline-block; width: auto; padding: 10px 20px;">Order Now</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card" onclick="toggleDetails(<?php echo $order['id']; ?>)">
                        <div class="order-header">
                            <div>
                                <strong>Order #<?php echo $order['id']; ?></strong>
                                <br>
                                <small>Placed on: <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></small>
                            </div>
                            <div style="text-align: right;">
                                <div class="order-status status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </div>
                                <div style="font-weight: bold; color: #8B4513; margin-top: 5px;">
                                    $<?php echo number_format($order['total_amount'], 2); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div style="color: #666; font-size: 0.9em;">
                            <?php echo $order['item_count']; ?> items • 
                            Payment: <?php echo ucfirst($order['payment_method']); ?> 
                            (<?php echo ucfirst($order['payment_status']); ?>)
                        </div>
                        
                        <div id="details-<?php echo $order['id']; ?>" class="order-details" style="display: none;">
                            <h4>Order Items:</h4>
                            <?php 
                            $details_stmt = $pdo->prepare("
                                SELECT oi.*, p.name as product_name 
                                FROM order_items oi 
                                JOIN products p ON oi.product_id = p.id 
                                WHERE oi.order_id = ?
                            ");
                            $details_stmt->execute([$order['id']]);
                            $items = $details_stmt->fetchAll();
                            ?>
                            
                            <?php foreach ($items as $item): ?>
                                <div class="detail-item">
                                    <span><?php echo htmlspecialchars($item['product_name']); ?> × <?php echo $item['quantity']; ?></span>
                                    <span>$<?php echo number_format($item['subtotal'], 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if ($order['special_instructions']): ?>
                                <div style="margin-top: 15px; padding: 10px; background: #fff; border-radius: 5px;">
                                    <strong>Special Instructions:</strong><br>
                                    <?php echo htmlspecialchars($order['special_instructions']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleDetails(orderId) {
            const details = document.getElementById('details-' + orderId);
            details.style.display = details.style.display === 'none' ? 'block' : 'none';
        }
    </script>
</body>
</html>