<?php

session_start();

require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

// Get customer ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: customers.php");
    exit();
}

$customer_id = intval($_GET['id']);

// Get customer details
$customer_query = "SELECT * FROM users WHERE user_id = ?";
$stmt = $conn->prepare($customer_query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if(!$customer) {
    header("Location: customers.php");
    exit();
}

// Get customer statistics
$stats_query = "SELECT 
    COUNT(DISTINCT o.order_id) as total_orders,
    COALESCE(SUM(o.total_amount), 0) as total_spent,
    MAX(o.created_at) as last_order_date,
    MIN(o.created_at) as first_order_date
FROM orders o
WHERE o.user_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $customer_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get customer orders
$orders_query = "SELECT o.*, 
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
FROM orders o
WHERE o.user_id = ?
ORDER BY o.created_at DESC
LIMIT 10";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bind_param("i", $customer_id);
$orders_stmt->execute();
$orders = $orders_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - DecorHub Admin</title>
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
           background-color:  #ebb47aff;
            color: white;
        }

        .btn-secondary:hover {
           background-color:  #e4bd93ff;
        }

        .btn-view {
            background: #17a2b8;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-view:hover {
            background: #138496;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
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

        .customer-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #ebb47aff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            margin: 0 auto 20px;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-box h4 {
            color: #666;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .stat-box .number {
            font-size: 20px;
            font-weight: bold;
            color: #1e3c72;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
        }

        th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #dee2e6;
            font-size: 14px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            color: #666;
            font-size: 14px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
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

        .no-orders {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">
            <img src="../assets/images/Decor.png" alt="Decorhub logo" class="navbar-logo">
            <h2>Decorhub Admin</h2>
        </a>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="products.php">Products</a>
                <a href="categories.php">Categories</a>
                <a href="orders.php">Orders</a>
                <a href="customers.php" class="active">Customers</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Customer Details</h2>
            <a href="customers.php" class="btn btn-secondary">← Back to Customers</a>
        </div>

        <div class="content-grid">
            <!-- Customer Info -->
            <div>
                <div class="card" style="margin-bottom: 20px;">
                    <div class="customer-avatar">
                        <?php 
                        $initials = strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1));
                        echo $initials;
                        ?>
                    </div>
                    
                    <h3 style="text-align: center; border: none; margin-bottom: 10px;">
                        <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                    </h3>
                    <p style="text-align: center; color: #666; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($customer['email']); ?>
                    </p>

                    <div class="info-row">
                        <span class="info-label">Customer ID:</span>
                        <span class="info-value">#<?php echo $customer['user_id']; ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Joined:</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></span>
                    </div>

                    <?php if(!empty($customer['address'])): ?>
                    <div class="info-row">
                        <span class="info-label">Address:</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($customer['address'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Statistics -->
                <div class="card">
                    <h3>Statistics</h3>
                    
                    <div class="stats-grid">
                        <div class="stat-box">
                            <h4>Total Orders</h4>
                            <div class="number"><?php echo $stats['total_orders']; ?></div>
                        </div>

                        <div class="stat-box">
                            <h4>Total Spent</h4>
                            <div class="number" style="font-size: 18px;">Rs <?php echo number_format($stats['total_spent'], 2); ?></div>
                        </div>

                        <div class="stat-box">
                            <h4>Last Order</h4>
                            <div class="number" style="font-size: 14px;">
                                <?php 
                                if($stats['last_order_date']) {
                                    echo date('M d, Y', strtotime($stats['last_order_date']));
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order History -->
            <div class="card">
                <h3>Order History (Recent 10)</h3>

                <?php if($orders->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo !empty($order['order_number']) ? '#' . htmlspecialchars($order['order_number']) : '#' . str_pad($order['order_id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['item_count']; ?> item(s)</td>
                                    <td><strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order_view.php?id=<?php echo $order['order_id']; ?>" class="btn btn-view">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-orders">
                        <p>No orders yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>