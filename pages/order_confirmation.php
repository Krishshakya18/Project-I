<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit();
}

// Get order details with shipping address
$stmt = $conn->prepare("
    SELECT o.*, 
           sa.customer_name, sa.phone, sa.email, sa.address, sa.city, sa.postal_code,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
    FROM orders o
    LEFT JOIN shipping_addresses sa ON o.shipping_address_id = sa.shipping_address_id
    WHERE o.order_id = ? AND o.user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Get order items
$stmt = $conn->prepare("
    SELECT oi.*, p.image_url
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = "Order Confirmation";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - DecorHub</title>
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

        .navbar h2 {
            font-size: 24px;
        }

        .navbar-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .navbar a:hover {
            background: rgba(255,255,255,0.2);
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .confirmation-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .success-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }

        .confirmation-card h1 {
            color: #27ae60;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .confirmation-card .subtitle {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
        }

        .order-info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin: 30px 0;
            text-align: left;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #333;
        }

        .info-value {
            color: #666;
        }

        .order-number {
            color: #ebb47aff;
            font-weight: 700;
            font-size: 20px;
        }

        .order-items-section {
            margin: 30px 0;
            text-align: left;
        }

        .order-items-section h2 {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .order-item-image {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .order-item-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .order-item-details {
            flex: 1;
        }

        .order-item-name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .order-item-meta {
            color: #666;
            font-size: 14px;
        }

        .order-item-price {
            text-align: right;
            font-weight: 700;
            color: #333;
            font-size: 18px;
        }

        .total-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 16px;
        }

        .total-row.final {
            border-top: 2px solid #ddd;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 22px;
            font-weight: 700;
            color: #000;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #333;
            border: 2px solid #ddd;
        }

        .btn-secondary:hover {
            border-color: #ebb47aff;
            color: #ebb47aff;
        }

        .delivery-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: left;
        }

        .delivery-info h3 {
            color: #1976d2;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .delivery-info p {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
        }

        .payment-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .payment-status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .payment-status.paid {
            background: #d4edda;
            color: #155724;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.processing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-badge.shipped {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-badge.delivered {
            background: #d4edda;
            color: #155724;
        }

        @media (max-width: 768px) {
            .confirmation-card {
                padding: 25px;
            }

            .confirmation-card h1 {
                font-size: 24px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .order-item {
                flex-direction: column;
                text-align: center;
            }

            .order-item-image {
                margin: 0 auto;
            }

            .order-item-price {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <h2>🏠 DecorHub</h2>
            <div class="navbar-links">
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="../includes/logout.php">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="confirmation-card">
            <div class="success-icon">✅</div>
            <h1>Order Confirmed!</h1>
            <p class="subtitle">Thank you for your purchase. Your order has been received and is being processed.</p>

            <div class="order-info-box">
                <div class="info-row">
                    <span class="info-label">Order Number</span>
                    <span class="info-value order-number"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Order Date</span>
                    <span class="info-value"><?php echo date('F j, Y, g:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Method</span>
                    <span class="info-value"><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Status</span>
                    <span class="info-value">
                        <span class="payment-status <?php echo $order['payment_status']; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Order Status</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo $order['order_status']; ?>">
                            <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Items</span>
                    <span class="info-value"><?php echo $order['item_count']; ?> item(s)</span>
                </div>
            </div>

            <div class="delivery-info">
                <h3>📦 Delivery Information</h3>
                <p>
                    <strong>Delivery to:</strong> <?php echo htmlspecialchars($order['customer_name']); ?><br>
                    <strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?>, 
                    <?php echo htmlspecialchars($order['city']); ?>
                    <?php if($order['postal_code']): ?>
                        <?php echo htmlspecialchars($order['postal_code']); ?>
                    <?php endif; ?>
                    <br>
                    <strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?><br>
                    <strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?>
                </p>
            </div>

            <div class="order-items-section">
                <h2>Order Items</h2>
                <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <div class="order-item-image">
                            <?php if($item['image_url']): ?>
                                <img src="../uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            <?php else: ?>
                                <div style="font-size: 36px;">🖼️</div>
                            <?php endif; ?>
                        </div>
                        <div class="order-item-details">
                            <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <div class="order-item-meta">
                                Quantity: <?php echo $item['quantity']; ?> × Rs. <?php echo number_format($item['price'], 2); ?>
                            </div>
                        </div>
                        <div class="order-item-price">
                            Rs. <?php echo number_format($item['subtotal'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span>Rs. <?php echo number_format($order['total_amount'] / 1.13, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Tax (13% VAT)</span>
                    <span>Rs. <?php echo number_format($order['total_amount'] - ($order['total_amount'] / 1.13), 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Shipping</span>
                    <span>Free</span>
                </div>
                <div class="total-row final">
                    <span>Total</span>
                    <span>Rs. <?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>

            <div class="action-buttons">
                <a href="orders.php" class="btn btn-primary">View All Orders</a>
                <a href="products.php" class="btn btn-secondary">Continue Shopping</a>
            </div>
        </div>
    </div>
</body>
</html>