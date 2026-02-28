<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get order ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['id']);

// Get cart count for badge
$cart_count_query = $conn->query("SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id");
$cart_count = $cart_count_query->fetch_assoc()['count'];

// Get order details with shipping address - MUST verify user_id for security
$order_query = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
                sa.customer_name, sa.phone as shipping_phone, sa.email as shipping_email,
                sa.address, sa.city, sa.postal_code
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                LEFT JOIN shipping_addresses sa ON o.shipping_address_id = sa.shipping_address_id
                WHERE o.order_id = ? AND o.user_id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Redirect if order doesn't exist or doesn't belong to user
if(!$order) {
    header("Location: orders.php");
    exit();
}

// Get order items
$items_query = "SELECT oi.*, p.image_url as image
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
    <title>Order Details - DecorHub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #f7e2b8ff 0%, #f9f2e0ff 100%);
            line-height: 1.6;
            min-height: 100vh;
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
           color :white;
        }
        .navbar-brand:hover{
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
        .navbar-logo:hover{
            transform: scale(1.05);
        }
        .navbar h2 {
            font-size: 24px;
            margin: 0;
            line-height: 1;
            white-space: nowrap;
        }


        .nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .nav a:hover {
            background: rgba(255,255,255,0.2);
        }

        .nav a.active {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 1000px;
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

        .order-status-timeline {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .order-status-timeline h3 {
            color: #333;
            margin-bottom: 25px;
            font-size: 18px;
        }

        .timeline {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 30px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            right: 10%;
            height: 4px;
            background: #e5e7eb;
            z-index: 1;
        }

        .timeline-step {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .timeline-dot {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            border: 4px solid white;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .timeline-step.active .timeline-dot {
            background: #1e3c72;
            color: white;
        }

        .timeline-step.completed .timeline-dot {
            background: #4CAF50;
            color: white;
        }

        .timeline-label {
            font-size: 13px;
            font-weight: 600;
            color: #666;
        }

        .timeline-step.active .timeline-label,
        .timeline-step.completed .timeline-label {
            color: #333;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
        }

        .order-item {
            display: grid;
            grid-template-columns: 80px 1fr auto;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            align-items: center;
        }

        .order-item:last-of-type {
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
            font-size: 20px;
            font-weight: bold;
            color: #1e3c72;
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
            text-align: right;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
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

        .payment-pending {
            background: #fff3cd;
            color: #856404;
        }

        .payment-paid {
            background: #d4edda;
            color: #155724;
        }

        .payment-failed {
            background: #f8d7da;
            color: #721c24;
        }

        .address-text {
            color: #333;
            line-height: 1.8;
        }

        .address-text strong {
            display: block;
            margin-bottom: 5px;
        }

        @media (max-width: 968px) {
            .content-grid {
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

            .timeline {
                flex-wrap: wrap;
                gap: 15px;
            }

            .timeline::before {
                display: none;
            }

            .timeline-step {
                flex: 0 0 calc(50% - 10px);
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="products.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="Decorb Logo" class="navbar-logo">
                <h2>DecorHub</h2>
    </a>
            <nav class="nav">
                <a href="products.php">Products</a>
                <a href="orders.php" class="active">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Order Details</h2>
            <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
        </div>

        <div class="content-grid">
            <!-- Order Items -->
            <div>
                <div class="card">
                    <h3>Order Items</h3>
                    
                    <?php if($order_items->num_rows > 0): ?>
                        <?php while($item = $order_items->fetch_assoc()): ?>
                            <div class="order-item">
                                <div>
                                    <?php if(!empty($item['image'])): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($item['image']); ?>" alt="Product" class="item-img">
                                    <?php else: ?>
                                        <div class="item-img" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 32px;">
                                            📦
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="item-details">
                                    <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                    <p><strong>Quantity:</strong> <?php echo $item['quantity']; ?></p>
                                    <p><strong>Price:</strong> Rs. <?php echo number_format($item['price'], 2); ?> each</p>
                                </div>

                                <div class="item-price">
                                    <div class="price">Rs. <?php echo number_format($item['subtotal'], 2); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>

                        <!-- Order Summary -->
                        <div class="order-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span>Rs. <?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total:</span>
                                <span>Rs. <?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #666; padding: 20px;">No items found in this order.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order & Delivery Info -->
            <div>
                <!-- Order Information -->
                <div class="card">
                    <h3>Order Information</h3>
                    
                    <div class="info-row">
                        <span class="info-label">Order Number:</span>
                        <span class="info-value">
                            <?php echo !empty($order['order_number']) ? '#' . htmlspecialchars($order['order_number']) : '#' . str_pad($order_id, 5, '0', STR_PAD_LEFT); ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Order Date:</span>
                        <span class="info-value"><?php echo date('F d, Y', strtotime($order['created_at'])); ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Order Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Payment Status:</span>
                        <span class="info-value">
                            <span class="status-badge payment-<?php echo $order['payment_status']; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Payment Method:</span>
                        <span class="info-value"><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></span>
                    </div>
                </div>

                <!-- Delivery Information -->
                <div class="card">
                    <h3>Delivery Address</h3>
                    
                    <div class="address-text">
                        <div style="margin-bottom: 12px;">
                            <strong style="color: #666; font-size: 12px; font-weight: 600; text-transform: uppercase;">Customer Name</strong>
                            <div style="color: #333; font-weight: 600; margin-top: 4px;">
                                <?php 
                                // Use shipping address name if available, otherwise use user name
                                if(!empty($order['customer_name'])) {
                                    echo htmlspecialchars($order['customer_name']);
                                } else {
                                    echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']);
                                }
                                ?>
                            </div>
                        </div>

                        <?php 
                        // Use shipping phone if available, otherwise use user phone
                        $display_phone = !empty($order['shipping_phone']) ? $order['shipping_phone'] : $order['phone'];
                        if(!empty($display_phone)): 
                        ?>
                            <div style="margin-bottom: 12px;">
                                <strong style="color: #666; font-size: 12px; font-weight: 600; text-transform: uppercase;">Phone Number</strong>
                                <div style="color: #333; margin-top: 4px;"><?php echo htmlspecialchars($display_phone); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php 
                        // Use shipping email if available, otherwise use user email
                        $display_email = !empty($order['shipping_email']) ? $order['shipping_email'] : $order['email'];
                        if(!empty($display_email)): 
                        ?>
                            <div style="margin-bottom: 12px;">
                                <strong style="color: #666; font-size: 12px; font-weight: 600; text-transform: uppercase;">Email</strong>
                                <div style="color: #333; margin-top: 4px;"><?php echo htmlspecialchars($display_email); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($order['address'])): ?>
                            <div style="margin-bottom: 12px;">
                                <strong style="color: #666; font-size: 12px; font-weight: 600; text-transform: uppercase;">Address</strong>
                                <div style="color: #333; margin-top: 4px;"><?php echo nl2br(htmlspecialchars($order['address'])); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($order['city']) || !empty($order['postal_code'])): ?>
                            <div style="margin-bottom: 12px;">
                                <strong style="color: #666; font-size: 12px; font-weight: 600; text-transform: uppercase;">City </strong>
                                <div style="color: #333; margin-top: 4px;">
                                    <?php echo htmlspecialchars($order['city']); ?><?php echo !empty($order['postal_code']) ? ' - ' . htmlspecialchars($order['postal_code']) : ''; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if(empty($order['address']) && $order['shipping_address_id']): ?>
                            <span style="color: #666; font-size: 14px;">Shipping Address ID: #<?php echo $order['shipping_address_id']; ?></span>
                        <?php elseif(empty($order['address']) && empty($order['shipping_address_id'])): ?>
                            <span style="color: #999; font-style: italic;">No shipping address provided</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>