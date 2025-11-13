<?php
// get_order_items.php
require_once 'config.php';

if (isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id']);
    
    try {
        $stmt = $pdo->prepare("
            SELECT product_id, quantity 
            FROM order_items 
            WHERE order_id = ?
        ");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($items);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error fetching order items']);
    }
}
?>