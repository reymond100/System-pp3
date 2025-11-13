<?php
// get_receipt.php
require_once 'config.php';

if (!isset($_GET['order_id'])) {
    die('Order ID required');
}

$order_id = $_GET['order_id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found');
}

// Get order items
$items_stmt = $pdo->prepare("
    SELECT oi.*, p.name as product_name 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$items_stmt->execute([$order_id]);
$items = $items_stmt->fetchAll();
?>

<div class="receipt-header">
    <h2>☕ Mons Coffeeshop</h2>
    <p>Coffee Shop Receipt</p>
    <p>Order #<?php echo $order['id']; ?></p>
    <?php if ($order['status'] === 'cancelled'): ?>
        <div style="color: #dc3545; font-weight: bold; margin-top: 10px;">
            ⚠️ ORDER CANCELLED
        </div>
    <?php endif; ?>
</div>

<div class="receipt-info">
    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
    <p><strong>Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></p>
    <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
    <?php if ($order['status'] === 'cancelled' && $order['cancelled_at']): ?>
        <p><strong>Cancelled:</strong> <?php echo date('M j, Y g:i A', strtotime($order['cancelled_at'])); ?></p>
    <?php endif; ?>
</div>

<?php if ($order['status'] === 'cancelled' && $order['cancellation_reason']): ?>
<div class="cancelled-info" style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;">
    <strong>Cancellation Reason:</strong><br>
    <?php echo htmlspecialchars($order['cancellation_reason']); ?>
</div>
<?php endif; ?>

<div class="receipt-items">
    <h3>Order Items:</h3>
    <?php foreach ($items as $item): ?>
    <div class="receipt-item">
        <span><?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($item['product_name']); ?></span>
        <span>₱<?php echo number_format($item['subtotal'], 2); ?></span>
    </div>
    <?php endforeach; ?>
</div>

<div class="receipt-total">
    <span>Total:</span>
    <span>₱<?php echo number_format($order['total_amount'], 2); ?></span>
</div>

<?php if ($order['special_instructions'] && $order['status'] !== 'cancelled'): ?>
<div class="receipt-notes">
    <p><strong>Special Instructions:</strong></p>
    <p><?php echo htmlspecialchars($order['special_instructions']); ?></p>
</div>
<?php endif; ?>

<div class="receipt-footer">
    <?php if ($order['status'] === 'cancelled'): ?>
        <p style="color: #dc3545; font-weight: bold;">This order has been cancelled</p>
    <?php else: ?>
        <p>Thank you for your order!</p>
        <p>Visit us again soon!</p>
    <?php endif; ?>
</div>

<style>
.receipt-header {
    text-align: center;
    margin-bottom: 20px;
    border-bottom: 2px dashed #333;
    padding-bottom: 15px;
}
.receipt-header h2 {
    color: #2E8B57;
    margin-bottom: 5px;
    font-size: 1.5em;
}
.receipt-info {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px dashed #ddd;
}
.receipt-info p {
    margin: 5px 0;
}
.receipt-items {
    margin: 20px 0;
}
.receipt-items h3 {
    margin-bottom: 10px;
    color: #333;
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
    font-size: 1.2em;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px dashed #333;
}
.receipt-notes {
    margin: 15px 0;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 5px;
}
.receipt-footer {
    text-align: center;
    margin-top: 20px;
    color: #666;
    font-size: 0.9em;
    border-top: 1px dashed #ddd;
    padding-top: 15px;
}
.print-btn {
    background: #2E8B57;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1em;
    margin-top: 15px;
    width: 100%;
}
.close-receipt {
    background: #6c757d;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    margin-top: 10px;
    width: 100%;
}

@media print {
    .print-btn, .close-receipt {
        display: none;
    }
    body {
        background: white !important;
    }
    .receipt-content {
        box-shadow: none !important;
        margin: 0 !important;
        padding: 20px !important;
    }
}
</style>