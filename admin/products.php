<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

// Handle delete action
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    
    // Get product image to delete
    $img_query = $conn->prepare("SELECT image_url FROM products WHERE product_id = ?");
    $img_query->bind_param("i", $product_id);
    $img_query->execute();
    $img_result = $img_query->get_result();
    
    if($img_result->num_rows > 0) {
        $product = $img_result->fetch_assoc();
        
        // Delete image file if exists
        if(!empty($product['image_url']) && file_exists("../uploads/products/" . $product['image_url'])) {
            unlink("../uploads/products/" . $product['image_url']);
        }
        
        // Delete product
        $delete_stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $delete_stmt->bind_param("i", $product_id);
        
        if($delete_stmt->execute()) {
            $success_msg = "Product deleted successfully!";
        } else {
            $error_msg = "Error deleting product!";
        }
    }
}

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$style_filter = isset($_GET['style']) ? intval($_GET['style']) : 0; 

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = [];
$params = [];
$types = '';

if(!empty($search)) {
    $where_conditions[] = "p.product_name LIKE ?";
    $search_param = "%$search%";
    $params[] = $search_param;
    $types .= 's';
}

if($category_filter > 0) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}
if($style_filter > 0) {
    $where_conditions[] = "p.style_id = ?";
    $params[] = $style_filter;
    $types .= 'i';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products p $where_clause";
if(!empty($params)) {
    $count_stmt = $conn->prepare($count_sql);
    if(!empty($types)) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total_products = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_products = $conn->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total_products / $per_page);

// products with category name
$sql = "SELECT p.product_id, p.product_name, p.price, p.stock_quantity, p.image_url, p.category_id, p.style_id,
        c.category_name as room_name, s.category_name as style_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id AND c.category_type='room'
        LEFT JOIN categories s ON p.style_id=s.category_id AND s.category_type='style'
        $where_clause 
        ORDER BY p.product_id DESC 
        LIMIT $per_page OFFSET $offset";


if(!empty($params)) {
    $stmt = $conn->prepare($sql);
    
    $final_params = $params;
    $final_types = $types;
    
    if(!empty($final_types)) {
        $stmt->bind_param($final_types, ...$final_params);
    }
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query($sql);
}

//room
$room_categories = $conn->query("SELECT category_id, category_name FROM categories WHERE category_type = 'room' ORDER BY category_name ASC");
//style
$style_categories = $conn->query("SELECT category_id, category_name FROM categories WHERE category_type = 'style' ORDER BY category_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - DecorHub Admin</title>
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
        .admin-nav {
            display: flex;
            gap: 20px;
            align-items: center;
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
        @media(max-width:768px){
            .navbar-content{
                flex-direction: column;
                gap: 15px;
            }
            .navbar-brand{
                flex-direction:row ;
                justify-content: center;
            }
            .navbar-logo{
                height: 40px;
                width: 40px;
            }
            .admin-nav{
                flex-wrap: wrap;
                justify-content: center;
                gap:10px;
            }
        }

        .container {
            max-width: 1400px;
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

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-edit {
            background: #28a745;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-edit:hover {
            background: #218838;
        }

        .filters-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #555;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .products-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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

        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .stock-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .stock-in {
            background: #d4edda;
            color: #155724;
        }

        .stock-low {
            background: #fff3cd;
            color: #856404;
        }

        .stock-out {
            background: #f8d7da;
            color: #721c24;
        }

        .actions {
            display: flex;
            gap: 8px;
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

        .no-products {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-products-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        @media (max-width: 968px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }

            table {
                font-size: 14px;
            }

            .product-img {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="dashboard.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="DecorHub Logo" class="navbar-logo">
                <h2>DecorHub Admin</h2>
            </a>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="products.php" class="active">Products</a>
                <a href="categories.php">Categories</a>
                <a href="orders.php">Orders</a>
                <a href="customers.php">Customers</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Products Management</h2>
            <a href="product_add.php" class="btn btn-primary">+ Add New Product</a>
        </div>

        <?php if(isset($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if(isset($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>

       
        <div class="filters-card">
            <form method="GET" action="">
                <div class="filters-grid" style="grid-template-columns: 2fr 1fr 1fr auto;">
                    <div class="form-group">
                        <label for="search">Search Products</label>
                        <input type="text" id="search" name="search" placeholder="Search by product name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="form-group">
                        <label for="category">Room Category</label>
                        <select id="category" name="category">
                            <option value="0">All Rooms</option>
                            <?php 
                            if($room_categories && $room_categories->num_rows > 0):
                                while($cat = $room_categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php 
                                endwhile;
                            endif;
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="style">Style Category</label>
                        <select name="style" id="style">
                            <option value="0">All Styles</option>
                            <?php
                            if($style_categories && $style_categories->num_rows > 0):
                                 while($style = $style_categories->fetch_assoc()):
                            ?>
                            <option value="<?php echo $style['category_id']; ?>"<?php echo $style_filter == $style['category_id'] ? 'selected' : '';?>>
                                <?php echo htmlspecialchars($style['category_name']);?>
                            </option>
                            <?php 
                                endwhile;
                            endif;
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </form>
        </div>

       
        <div class="products-card">
            <?php if($products && $products->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($product = $products->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if(!empty($product['image_url'])): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="Product" class="product-img">
                                    <?php else: ?>
                                        <div class="product-img" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999;">No img</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                </td>
                                <td>
                                  <strong>Room:</strong><?php echo htmlspecialchars($product['room_name'] ?? 'None'); ?><br>
                                  <strong>Style:</strong><?php echo htmlspecialchars($product['style_name'] ?? 'None'); ?> 
                                </td>
                                <td><strong>Rs.<?php echo number_format($product['price'], 1); ?></strong></td>
                                <td><?php echo $product['stock_quantity']; ?></td>
                                <td>
                                    <?php 
                                    $stock = $product['stock_quantity'];
                                    if($stock > 10) {
                                        echo '<span class="stock-badge stock-in">In Stock</span>';
                                    } elseif($stock > 0) {
                                        echo '<span class="stock-badge stock-low">Low Stock</span>';
                                    } else {
                                        echo '<span class="stock-badge stock-out">Out of Stock</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="product_edit.php?id=<?php echo $product['product_id']; ?>" class="btn btn-edit">Edit</a>
                                        <a href="?delete=<?php echo $product['product_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                
                <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&style=<?php echo $style_filter; ?>">← Previous</a>
                        <?php endif; ?>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&style=<?php echo $style_filter; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>$style=<?php echo $style_filter; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-icon">📦</div>
                    <h3>No Products Found</h3>
                    <p>Start by adding your first product!</p>
                    <a href="product_add.php" class="btn btn-primary" style="margin-top: 20px;">Add Product</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>