<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

// Get order ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// Get order details
$order_query = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone 
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.order_id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if(!$order) {
    header("Location: orders.php");
    exit();
}

// Get order items
$items_query = "SELECT oi.*, p.product_name, p.image_url as image
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$order_items = $items_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order_id, 5, '0', STR_PAD_LEFT); ?> - DecorHub Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
             background: linear-gradient(135deg, #f7e2b8ff 0%, #f9f2e0ff 100%);
        }

        .navbar {
            background-color: #ebb47aff;
            color: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
                .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
           text-decoration: none;
           color : white;
        }

        .navbar-brand:hover h2{
            opacity: 0.9;
        }

        .navbar-logo {
            height: 60px;
            width: 60px;
            object-fit: contain;
            transition: transform 0.3s ease;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .navbar-brand:hover .navbar-logo{
            transform: scale(1.05);
        }
        
        .navbar h2 {
            font-size: 24px;
            margin: 0;
            line-height: 1;
            white-space: nowrap;
        }
        .admin-header h1 {
            font-size: 24px;
        }

        .admin-nav {
            display: flex;
            gap: 20px;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .admin-nav a:hover {
            background: rgba(255,255,255,0.2);
        }

        .admin-nav a.active {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h2 {
            color: #333;
            font-size: 28px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .order-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-shipped {
            background: #e2d9f3;
            color: #6f42c1;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #666;
            font-weight: 600;
        }

        .info-value {
            color: #333;
        }

        .order-item {
            display: grid;
            grid-template-columns: 80px 1fr auto;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            background: #f0f0f0;
        }

        .item-details h4 {
            color: #333;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .item-details p {
            color: #666;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .item-price {
            text-align: right;
        }

        .item-price .price {
            font-size: 18px;
            font-weight: bold;
            color: #1e3c72;
        }

        .item-price .qty {
            color: #666;
            font-size: 14px;
        }

        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 15px;
        }

        .summary-row.total {
            border-top: 2px solid #dee2e6;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 18px;
            font-weight: bold;
            color: #1e3c72;
        }

        .customer-info p {
            margin-bottom: 10px;
            color: #666;
            line-height: 1.6;
        }

        .customer-info strong {
            color: #333;
        }

        @media (max-width: 968px) {
            .order-grid {
                grid-template-columns: 1fr;
            }

            .order-item {
                grid-template-columns: 60px 1fr;
                gap: 10px;
            }

            .item-img {
                width: 60px;
                height: 60px;
            }

            .item-price {
                grid-column: 2 / 3;
                text-align: left;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">
            <img src="../assets/images/Decor.png" alt="Decorhub logo" class="navbar-logo">
            <h2>DecorHub Admin</h2>
        </a>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="products.php">Products</a>
                <a href="categories.php">Categories</a>
                <a href="orders.php" class="active">Orders</a>
                <a href="customers.php">Customers</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Order #<?php echo str_pad($order_id, 5, '0', STR_PAD_LEFT); ?></h2>
            <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
        </div>

        <div class="order-grid">
            <!-- Order Items -->
            <div class="card">
                <h3>Order Items</h3>
                
                <?php if($order_items->num_rows > 0): ?>
                    <?php while($item = $order_items->fetch_assoc()): ?>
                        <div class="order-item">
                            <div>
                                <?php if(!empty($item['image'])): ?>
                                    <img src="../uploads/products/<?php echo htmlspecialchars($item['image']); ?>" alt="Product" class="item-img">
                                <?php else: ?>
                                    <div class="item-img" style="display: flex; align-items: center; justify-content: center; color: #999;">
                                        No img
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="item-details">
                                <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                <p><strong>Quantity:</strong> <?php echo $item['quantity']; ?></p>
                                <p><strong>Unit Price:</strong> Rs.<?php echo number_format($item['price'], 2); ?></p>
                            </div>

                            <div class="item-price">
                                <div class="price">Rs.<?php echo number_format($item['quantity'] * $item['price'], 2); ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <!-- Order Summary -->
                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>Rs.<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span>Rs.0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax:</span>
                            <span>Rs.0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span>Rs.<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 20px;">No items found for this order.</p>
                <?php endif; ?>
            </div>

            <div>
                <!-- Order Information -->
                <div class="card" style="margin-bottom: 20px;">
                    <h3>Order Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Order ID:</span>
                        <span class="info-value">#<?php echo str_pad($order_id, 5, '0', STR_PAD_LEFT); ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Order Date:</span>
                        <span class="info-value"><?php echo date('F d, Y H:i', strtotime($order['created_at'])); ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Payment Method:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['payment_method'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Total Amount:</span>
                        <span class="info-value" style="font-weight: bold; color: #1e3c72;">
                            Rs.<?php echo number_format($order['total_amount'], 2); ?>
                        </span>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="card">
                    <h3>Customer Information</h3>
                    
                    <div class="customer-info">
                        <p><strong>Name:</strong><br>
                        <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>

                        <p><strong>Email:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>" style="color: #1e3c72; text-decoration: none;">
                            <?php echo htmlspecialchars($order['email']); ?>
                        </a></p>

                        <?php if(!empty($order['phone'])): ?>
                        <p><strong>Phone:</strong><br>
                        <?php echo htmlspecialchars($order['phone']); ?></p>
                        <?php endif; ?>

                        <?php if(!empty($order['shipping_address'])): ?>
                        <p><strong>Shipping Address:</strong><br>
                        <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>