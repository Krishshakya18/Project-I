<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Auto-update payment status to 'paid' for delivered orders with pending payment
$auto_update_query = "UPDATE orders 
                      SET payment_status = 'paid' 
                      WHERE user_id = ? 
                      AND order_status = 'delivered' 
                      AND payment_status = 'pending'";
$auto_stmt = $conn->prepare($auto_update_query);
$auto_stmt->bind_param("i", $user_id);
$auto_stmt->execute();

// Get cart count for badge
$cart_count_query = $conn->query("SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id");
$cart_count = $cart_count_query->fetch_assoc()['count'];

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total orders count
$count_query = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$total_orders = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $per_page);

// Get user's orders
$orders_query = "SELECT o.order_id, o.order_number, o.total_amount, o.order_status, 
                 o.payment_status, o.payment_method, o.created_at,
                 (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
                 FROM orders o
                 WHERE o.user_id = ?
                 ORDER BY o.created_at DESC
                 LIMIT ? OFFSET ?";

$stmt = $conn->prepare($orders_query);
$stmt->bind_param("iii", $user_id, $per_page, $offset);
$stmt->execute();
$orders = $stmt->get_result();

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    COALESCE(SUM(total_amount), 0) as total_spent
FROM orders WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - DecorHub</title>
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
            height: 60x;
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

        .navbar a.active {
            background: rgba(255,255,255,0.3);
        }

        .cart-badge {
            position: relative;
        }

        .cart-badge .badge {
            background: #ff4757;
            color: white;
            border-radius: 50%;
            margin-left: 5px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: bold;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header h2 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #666;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #666;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #1e3c72;
        }

        .orders-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .order-item {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .order-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: #1e3c72;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-number {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }

        .order-date {
            color: #666;
            font-size: 14px;
        }

        .order-body {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .order-info {
            display: flex;
            flex-direction: column;
        }

        .order-info label {
            color: #666;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .order-info .value {
            color: #333;
            font-weight: 600;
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

        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .order-total {
            font-size: 20px;
            font-weight: bold;
            color: #ebb47aff;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(220, 53, 69, 0.4);
        }

        .btn-danger:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
            transform: none;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-group {
            display: flex;
            gap: 10px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border-radius: 5px;
            text-decoration: none;
            color: #555;
            background: white;
            border: 1px solid #dee2e6;
        }

        .pagination a:hover {
            background: #ebb47aff;
            color: white;
        }

        .pagination .active {
            background: #ebb47aff;
            color: white;
        }

        .no-orders {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-orders-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: #333;
            font-size: 22px;
            margin-bottom: 10px;
        }

        .modal-body {
            margin-bottom: 25px;
            color: #666;
            line-height: 1.6;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes fadeOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(20px); }
        }

        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .order-body {
                grid-template-columns: 1fr;
            }

            .order-footer {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .btn-group {
                flex-direction: column;
                width: 100%;
            }
            
            .btn-group .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Cancel Order Modal -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Cancel Order</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel this order?</p>
                <p><strong>Note:</strong> Once cancelled, this action cannot be undone. The items will be returned to stock.</p>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal()" class="btn btn-secondary">No, Keep Order</button>
                <button onclick="cancelOrder()" class="btn btn-danger" id="confirmCancelBtn">Yes, Cancel Order</button>
            </div>
        </div>
    </div>

    <!-- Alert Container for notifications -->
    <div id="alertContainer" style="position: fixed; top: 80px; right: 20px; z-index: 2000; max-width: 400px;"></div>

    <div class="navbar">
        <div class="navbar-content">
            <a href="products.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="DecorHub Logo" class="navbar-logo">
                <h2>DecorHub</h2>
            </a>
            <div class="navbar-links">
                <a href="products.php">Products</a>
                <a href="cart.php" class="cart-badge">
                    Cart
                    <?php if(isset($cart_count) && $cart_count > 0): ?>
                        <span class="badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="orders.php" class="active">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="../includes/logout.php">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>My Orders</h2>
            <p>View and track your orders</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
            </div>

            <div class="stat-card">
                <h3>Pending Orders</h3>
                <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
            </div>

            <div class="stat-card">
                <h3>Delivered</h3>
                <div class="stat-number"><?php echo $stats['delivered_orders']; ?></div>
            </div>

            <div class="stat-card">
                <h3>Total Spent</h3>
                <div class="stat-number">Rs <?php echo number_format($stats['total_spent'], 2); ?></div>
            </div>
        </div>

        <!-- Orders List -->
        <div class="orders-card">
            <?php if($orders->num_rows > 0): ?>
                <?php while($order = $orders->fetch_assoc()): ?>
                    <div class="order-item">
                        <div class="order-header">
                            <div>
                                <div class="order-number">
                                    Order <?php echo !empty($order['order_number']) ? '#' . htmlspecialchars($order['order_number']) : '#' . str_pad($order['order_id'], 5, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div class="order-date">
                                    Placed on <?php echo date('F d, Y', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-body">
                            <div class="order-info">
                                <label>Items</label>
                                <span class="value"><?php echo $order['item_count']; ?> item(s)</span>
                            </div>

                            <div class="order-info">
                                <label>Payment Method</label>
                                <span class="value"><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></span>
                            </div>

                            <div class="order-info">
                                <label>Payment Status</label>
                                <span class="status-badge payment-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </div>

                            <div class="order-info">
                                <label>Order Total</label>
                                <span class="value" style="font-size: 18px; color: #ebb47aff;">
                                    Rs. <?php echo number_format($order['total_amount'], 2); ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-footer">
                            <div>
                                <?php if($order['order_status'] == 'pending'): ?>
                                    <span style="color: #666; font-size: 14px;">⏱️ Preparing your order...</span>
                                <?php elseif($order['order_status'] == 'processing'): ?>
                                    <span style="color: #666; font-size: 14px;">📦 Order is being processed</span>
                                <?php elseif($order['order_status'] == 'shipped'): ?>
                                    <span style="color: #666; font-size: 14px;">🚚 Order is on the way</span>
                                <?php elseif($order['order_status'] == 'delivered'): ?>
                                    <span style="color: #155724; font-size: 14px;">✅ Order delivered successfully</span>
                                <?php elseif($order['order_status'] == 'cancelled'): ?>
                                    <span style="color: #721c24; font-size: 14px;">❌ Order cancelled</span>
                                <?php endif; ?>
                            </div>
                            <div class="btn-group">
                                <a href="order_details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary">View Details</a>
                                <?php if(in_array($order['order_status'], ['pending', 'processing'])): ?>
                                    <button onclick="confirmCancelOrder(<?php echo $order['order_id']; ?>)" 
                                            class="btn btn-danger cancel-order-btn" 
                                            data-order-id="<?php echo $order['order_id']; ?>">
                                        Cancel Order
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>

                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>">← Previous</a>
                        <?php endif; ?>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-orders">
                    <div class="no-orders-icon">📦</div>
                    <h3>No Orders Yet</h3>
                    <p>You haven't placed any orders yet.</p>
                    <a href="products.php" class="btn btn-primary" style="margin-top: 20px;">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        let currentOrderId = null;

        function confirmCancelOrder(orderId) {
            currentOrderId = orderId;
            document.getElementById('cancelModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('cancelModal').style.display = 'none';
            currentOrderId = null;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        function cancelOrder() {
            if (!currentOrderId) return;
            
            const confirmBtn = document.getElementById('confirmCancelBtn');
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Cancelling...';
            
            // Send AJAX request
            fetch('cancel_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'order_id=' + currentOrderId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Order cancelled successfully!', 'success');
                    closeModal();
                    // Reload page after 1.5 seconds
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showAlert(data.message || 'Failed to cancel order', 'error');
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Yes, Cancel Order';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'error');
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Yes, Cancel Order';
            });
        }

        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-' + type;
            alertDiv.textContent = message;
            
            alertContainer.appendChild(alertDiv);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                alertDiv.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => {
                    alertDiv.remove();
                }, 300);
            }, 5000);
        }
    </script>
</body>
</html>