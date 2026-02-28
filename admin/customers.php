<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

// Handle delete action
if(isset($_POST['delete_customer'])) {
    $customer_id = intval($_POST['customer_id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete order items first
        $conn->query("DELETE oi FROM order_items oi 
                     INNER JOIN orders o ON oi.order_id = o.order_id 
                     WHERE o.user_id = $customer_id");
        
        // Delete orders
        $conn->query("DELETE FROM orders WHERE user_id = $customer_id");
        
        // Delete user
        $conn->query("DELETE FROM users WHERE user_id = $customer_id");
        
        $conn->commit();
        $_SESSION['success_message'] = "Customer deleted successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Error deleting customer: " . $e->getMessage();
    }
    
    header("Location: customers.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build query
$where_clause = '';
$params = [];
$types = '';

if(!empty($search)) {
    $where_clause = "WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
    $types = 'sss';
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users u $where_clause";
if(!empty($params)) {
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total_customers = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_customers = $conn->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total_customers / $per_page);

// Get customers with order statistics
$sql = "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone, u.created_at,
        COUNT(DISTINCT o.order_id) as total_orders,
        COALESCE(SUM(o.total_amount), 0) as total_spent,
        MAX(o.created_at) as last_order_date
        FROM users u
        LEFT JOIN orders o ON u.user_id = o.user_id
        $where_clause
        GROUP BY u.user_id
        ORDER BY u.created_at DESC
        LIMIT $per_page OFFSET $offset";

if(!empty($params)) {
    $stmt = $conn->prepare($sql);
    if(!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $customers = $stmt->get_result();
} else {
    $customers = $conn->query($sql);
}

// Get customer statistics
$stats = $conn->query("SELECT 
    COUNT(DISTINCT u.user_id) as total_customers,
    COUNT(DISTINCT o.order_id) as total_orders,
    COALESCE(SUM(o.total_amount), 0) as total_revenue,
    COUNT(DISTINCT CASE WHEN o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN u.user_id END) as active_customers
FROM users u
LEFT JOIN orders o ON u.user_id = o.user_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management - DecorHub Admin</title>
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

        .navbar{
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
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h2 {
            color: #333;
            font-size: 28px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1e3c72;
        }

        .stat-card.customers { border-left: 4px solid #FF9800; }
        .stat-card.orders { border-left: 4px solid #2196F3; }
        .stat-card.revenue { border-left: 4px solid #4CAF50; }
        .stat-card.active { border-left: 4px solid #9C27B0; }

        .search-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-form input {
            flex: 1;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
        }

        .search-form input:focus {
            outline: none;
            border-color: #1e3c72;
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
            font-size: 15px;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-view {
            background-color: #ebb47aff;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
            margin-right: 5px;
        }

        .btn-view:hover {
            background: #d9a369;
        }

        .btn-delete {
            background-color: #dc3545;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .customers-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #dee2e6;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            color: #666;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .customer-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-new {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-regular {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .badge-vip {
            background: #fff3e0;
            color: #e65100;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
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
            background: #1e3c72;
            color: white;
        }

        .pagination .active {
            background: #1e3c72;
            color: white;
        }

        .no-customers {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-customers-icon {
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
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: #dc3545;
            font-size: 24px;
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

        .btn-cancel {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
        }

        .btn-confirm-delete {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
        }

        .btn-confirm-delete:hover {
            background-color: #c82333;
        }

        @media (max-width: 968px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 10px;
            }

            .search-form {
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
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
                <a href="orders.php">Orders</a>
                <a href="customers.php" class="active">Customers</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Customers Management</h2>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success_message']; 
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php 
                echo $_SESSION['error_message']; 
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card customers">
                <h3>Total Customers</h3>
                <div class="stat-number"><?php echo $stats['total_customers']; ?></div>
            </div>

            <div class="stat-card orders">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
            </div>

            <div class="stat-card revenue">
                <h3>Total Revenue</h3>
                <div class="stat-number">Rs.<?php echo number_format($stats['total_revenue'], 0); ?></div>
            </div>

            <div class="stat-card active">
                <h3>Active (30 days)</h3>
                <div class="stat-number"><?php echo $stats['active_customers']; ?></div>
            </div>
        </div>

        <!-- Search -->
        <div class="search-card">
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="customers.php" class="btn btn-primary">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Customers Table -->
        <div class="customers-card">
            <?php if($customers && $customers->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th>Orders</th>
                            <th>Total Spent</th>
                            <th>Last Order</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($customer = $customers->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php
                                   $full_name = trim($customer['first_name'] . '' . $customer['last_name']);
                                   echo htmlspecialchars($full_name ? :'No Name');
                                   ?>
                                   </strong>
                                </td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                                <td><strong><?php echo $customer['total_orders']; ?></strong></td>
                                <td><strong style="color: #4CAF50;">Rs.<?php echo number_format($customer['total_spent'], 0); ?></strong></td>
                                <td>
                                    <?php 
                                    if($customer['last_order_date']) {
                                        echo date('M d, Y', strtotime($customer['last_order_date']));
                                    } else {
                                        echo '<span style="color: #999;">No orders</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="customer_view.php?id=<?php echo $customer['user_id']; ?>" class="btn btn-view">View</a>
                                        <button onclick="confirmDelete(<?php echo $customer['user_id']; ?>, '<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>')" class="btn btn-delete">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">← Previous</a>
                        <?php endif; ?>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-customers">
                    <div class="no-customers-icon">👥</div>
                    <h3>No Customers Found</h3>
                    <p><?php echo !empty($search) ? 'Try a different search term.' : 'No customers have registered yet.'; ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>⚠️ Confirm Deletion</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete customer <strong id="customerName"></strong>?</p>
                <p style="color: #dc3545; margin-top: 10px;">⚠️ This will also delete all their orders and order items. This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal()" class="btn btn-cancel">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="customer_id" id="deleteCustomerId">
                    <button type="submit" name="delete_customer" class="btn btn-confirm-delete">Yes, Delete</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(customerId, customerName) {
            document.getElementById('deleteCustomerId').value = customerId;
            document.getElementById('customerName').textContent = customerName;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>