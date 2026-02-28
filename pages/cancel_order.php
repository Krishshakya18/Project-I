<?php

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if order_id is provided
if(!isset($_POST['order_id']) || empty($_POST['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order']);
    exit();
}

$order_id = intval($_POST['order_id']);

// Start transaction
$conn->begin_transaction();

try {
    // Verify order belongs to user and check current status
    $check_query = "SELECT order_id, order_status, payment_status, payment_method 
                    FROM orders 
                    WHERE order_id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ii", $order_id, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if($result->num_rows === 0) {
        throw new Exception('Order not found');
    }
    
    $order = $result->fetch_assoc();
    
    // Check if order can be cancelled (only pending and processing orders)
    if(!in_array($order['order_status'], ['pending', 'processing'])) {
        throw new Exception('This order cannot be cancelled. Only pending or processing orders can be cancelled.');
    }
    
    // If order is already cancelled
    if($order['order_status'] === 'cancelled') {
        throw new Exception('This order is already cancelled');
    }
    
    // Update order status to cancelled
    $update_query = "UPDATE orders 
                     SET order_status = 'cancelled',
                         payment_status = 'failed',
                         updated_at = NOW()
                     WHERE order_id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ii", $order_id, $user_id);
    
    if(!$update_stmt->execute()) {
        throw new Exception('Failed to cancel order');
    }
    
    // Restore product quantities
    $items_query = "SELECT oi.product_id, oi.quantity 
                    FROM order_items oi
                    WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    while($item = $items_result->fetch_assoc()) {
        $restore_query = "UPDATE products 
                         SET stock_quantity = stock_quantity + ? 
                         WHERE product_id = ?";
        $restore_stmt = $conn->prepare($restore_query);
        $restore_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $restore_stmt->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Order cancelled successfully. Stock quantities have been restored.'
    ]);
    
} catch(Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>