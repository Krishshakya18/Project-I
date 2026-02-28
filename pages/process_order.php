<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get form data
$first_name = $conn->real_escape_string(trim($_POST['first_name']));
$last_name = $conn->real_escape_string(trim($_POST['last_name']));
$phone = $conn->real_escape_string(trim($_POST['phone']));
$email = $conn->real_escape_string(trim($_POST['email']));
$address = $conn->real_escape_string(trim($_POST['address']));
$city = $conn->real_escape_string(trim($_POST['city']));
$postal_code = $conn->real_escape_string(trim($_POST['postal_code'] ?? ''));
$order_notes = $conn->real_escape_string(trim($_POST['order_notes'] ?? ''));
$payment_method = $_POST['payment_method'];
$cart_items = $_POST['cart_items'] ?? [];

// Map payment method to your ENUM values
$payment_method_db = ($payment_method === 'cod') ? 'cash_on_delivery' : 'online_payment';

// Validate required fields
if (empty($first_name) || empty($last_name) || empty($phone) || empty($email) || 
    empty($address) || empty($city) || empty($cart_items)) {
    $_SESSION['error'] = 'Please fill in all required fields';
    header('Location: checkout.php?items=' . implode(',', $cart_items));
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Get cart items details
    $placeholders = str_repeat('?,', count($cart_items) - 1) . '?';
    $stmt = $conn->prepare("
        SELECT c.*, p.product_name, p.price, p.stock_quantity
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.cart_id IN ($placeholders) AND c.user_id = ?
    ");
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $types = str_repeat('i', count($cart_items)) . 'i';
    $params = array_merge($cart_items, [$user_id]);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = $result->fetch_all(MYSQLI_ASSOC);
    
    if (empty($items)) {
        throw new Exception('No items found in cart');
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($items as $item) {
        // Check stock availability
        if ($item['quantity'] > $item['stock_quantity']) {
            throw new Exception("Insufficient stock for {$item['product_name']}");
        }
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $shipping_fee = 250;
    $total = $subtotal + $shipping_fee;
    
    // Generate unique order number
    $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Create or get shipping address
    $customer_name = $first_name . ' ' . $last_name;
    
    // Check if shipping address already exists
    $stmt = $conn->prepare("
        SELECT shipping_address_id FROM shipping_addresses 
        WHERE user_id = ? AND address = ? AND city = ? AND phone = ?
        LIMIT 1
    ");
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $stmt->bind_param("isss", $user_id, $address, $city, $phone);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $shipping_address_id = $result->fetch_assoc()['shipping_address_id'];
    } else {
        // Insert new shipping address
        $stmt = $conn->prepare("
            INSERT INTO shipping_addresses (user_id, customer_name, phone, email, address, city, postal_code, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        
        if (!$stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        
        $stmt->bind_param("issssss", $user_id, $customer_name, $phone, $email, $address, $city, $postal_code);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to create shipping address: ' . $stmt->error);
        }
        
        $shipping_address_id = $conn->insert_id;
    }
    
    // Insert order
    $stmt = $conn->prepare("
        INSERT INTO orders (
            user_id, order_number, shipping_address_id, total_amount, 
            payment_method, payment_status, order_status, created_at
        ) VALUES (?, ?, ?, ?, ?, 'pending', 'pending', NOW())
    ");
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $stmt->bind_param(
        "isids",
        $user_id,
        $order_number,
        $shipping_address_id,
        $total,
        $payment_method_db
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to create order: ' . $stmt->error);
    }
    
    $order_id = $conn->insert_id;
    
    // Insert order items and update stock
    $stmt = $conn->prepare("
        INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $update_stock_stmt = $conn->prepare("
        UPDATE products 
        SET stock_quantity = stock_quantity - ?
        WHERE product_id = ? AND stock_quantity >= ?
    ");
    
    if (!$update_stock_stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    foreach ($items as $item) {
        $item_subtotal = $item['price'] * $item['quantity'];
        
        // Insert order item
        $stmt->bind_param(
            "iisidd",
            $order_id,
            $item['product_id'],
            $item['product_name'],
            $item['quantity'],
            $item['price'],
            $item_subtotal
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to add order items: ' . $stmt->error);
        }
        
        // Update stock
        $update_stock_stmt->bind_param(
            "iii",
            $item['quantity'],
            $item['product_id'],
            $item['quantity']
        );
        
        if (!$update_stock_stmt->execute()) {
            throw new Exception("Failed to update stock for {$item['product_name']}: " . $update_stock_stmt->error);
        }
        
        if ($update_stock_stmt->affected_rows === 0) {
            throw new Exception("Insufficient stock for {$item['product_name']}");
        }
    }
    
    // Remove items from cart
    $placeholders = str_repeat('?,', count($cart_items) - 1) . '?';
    $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id IN ($placeholders) AND user_id = ?");
    
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $types = str_repeat('i', count($cart_items)) . 'i';
    $params = array_merge($cart_items, [$user_id]);
    $stmt->bind_param($types, ...$params);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to clear cart: ' . $stmt->error);
    }
    
    // Commit transaction
    $conn->commit();
    
    // Set success message
    $_SESSION['success'] = 'Order placed successfully! Order Number: ' . $order_number;
    $_SESSION['order_number'] = $order_number;
    
    // Redirect to orders page
    header('Location: orders.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    
    $_SESSION['error'] = $e->getMessage();
    header('Location: checkout.php?items=' . implode(',', $cart_items));
    exit();
}
?>