<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';

// Check if user is logged in (but don't redirect)
$is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['user_name']);

// Get cart count only if logged in
$cart_count = 0;
if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $cart_count_query = $conn->query("SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id");
    $cart_count = $cart_count_query->fetch_assoc()['count'];
}

$page_title = "All Products";

//search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// category
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$style_filter = isset($_GET['style']) ? intval($_GET['style']) : 0;

// Pagination
$products_per_page = 8;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $products_per_page;

// category count
$room_counts = [];
$style_counts = [];

// room category count
$room_categories = $conn->query("SELECT c.category_id, c.category_name, COUNT(p.product_id) as product_count 
                                 FROM categories c 
                                 LEFT JOIN products p ON c.category_id = p.category_id 
                                 WHERE c.category_type = 'room' 
                                 GROUP BY c.category_id 
                                 ORDER BY c.category_name");

// style category counts
$style_categories = $conn->query("SELECT c.category_id, c.category_name, COUNT(p.product_id) as product_count 
                                  FROM categories c 
                                  LEFT JOIN products p ON c.category_id = p.style_id AND p.style_id is not null
                                  WHERE c.category_type = 'style' 
                                  GROUP BY c.category_id 
                                  ORDER BY c.category_name");

// SQL query for counting total products (for pagination)
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE 1=1";

if($search) {
    $count_sql .= " AND p.product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}

if($category_filter > 0) {
    $count_sql .= " AND p.category_id = " . $category_filter;
}

if($style_filter > 0) {
    $count_sql .= " AND p.style_id = " . $style_filter;
}

$total_result = $conn->query($count_sql);
$total_products = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $products_per_page);

// SQL query for products with pagination
$sql = "SELECT p.*, c.category_name, s.category_name as style_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        LEFT JOIN categories s ON p.style_id = s.category_id 
        WHERE 1=1";

if($search) {
    $sql .= " AND p.product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}

if($category_filter > 0) {
    $sql .= " AND p.category_id = " . $category_filter;
}

if($style_filter > 0) {
    $sql .= " AND p.style_id = " . $style_filter;
}

$sql .= " ORDER BY p.created_at DESC LIMIT $products_per_page OFFSET $offset";

$products_result = $conn->query($sql);

// Get total products count for "All Products" tab
$all_products_count = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'];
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

        .user-info {
            font-size: 14px;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .search-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .search-bar {
            display: flex;
            gap: 10px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #ebb47aff;
        }

        .search-bar button {
            padding: 12px 30px;
            background-color: #ebb47aff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .search-bar button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(235, 180, 122, 0.3);
        }

        .category-tabs-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .category-section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }

        .category-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .category-tabs:last-child {
            margin-bottom: 0;
        }

        .category-tab {
            padding: 12px 20px;
            background: #f5f5f5;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-decoration: none;
            color: #666;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .category-tab:hover {
            background: #e8e8e8;
            border-color: #ebb47aff;
        }

        .category-tab.active {
            background: #ebb47aff;
            color: white;
            border-color: #ebb47aff;
        }

        .category-tab .count {
            margin-left: 5px;
            font-size: 14px;
            opacity: 0.8;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .products-count {
            font-size: 16px;
            color: #666;
        }

        .products-count strong {
            color: #ebb47aff;
            font-size: 18px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .product-image {
            width: 100%;
            height: 250px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            color: #ccc;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .product-category {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
        }

        .product-price {
            font-size: 24px;
            font-weight: bold;
            color: #ebb47aff;
            margin-bottom: 15px;
        }

        .product-stock {
            font-size: 13px;
            margin-bottom: 15px;
            padding: 5px 10px;
            border-radius: 5px;
            display: inline-block;
        }

        .in-stock {
            background: #d4edda;
            color: #155724;
        }

        .out-stock {
            background: #f8d7da;
            color: #721c24;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f7e2b8ff 0%, #f9f2e0ff 100%);
            color: #333;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 40px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .pagination a,
        .pagination span {
            padding: 10px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-decoration: none;
            color: #666;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: #ebb47aff;
            color: white;
            border-color: #ebb47aff;
            transform: translateY(-2px);
        }

        .pagination .active {
            background: #ebb47aff;
            color: white;
            border-color: #ebb47aff;
        }

        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }

        .pagination .page-info {
            padding: 10px 20px;
            color: #666;
            font-weight: 500;
        }

        .no-products {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
        }

        .no-products h3 {
            color: #666;
            margin-bottom: 10px;
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: white;
            padding: 20px 25px;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            display: none;
            align-items: center;
            gap: 15px;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid #28a745;
        }

        .toast.error {
            border-left: 4px solid #dc3545;
        }

        /* Login Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .modal-header h2 {
            color: #333;
            margin-bottom: 10px;
        }

        .modal-header p {
            color: #666;
            font-size: 14px;
        }

        .modal-buttons {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .modal-btn {
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .modal-btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .modal-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .modal-btn-secondary {
            background: #f5f5f5;
            color: #666;
        }

        .modal-btn-secondary:hover {
            background: #e8e8e8;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px;
            color: #999;
            cursor: pointer;
            background: none;
            border: none;
        }

        .close-modal:hover {
            color: #333;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .navbar-content {
                flex-direction: column;
                gap: 15px;
            }
            .navbar-brand{
                flex-direction: row;
                justify-content: center;
            }
            .navbar-logo{
                height: 40px;
                width: 40px;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }

            .category-tabs {
                flex-direction: column;
            }

            .category-tab {
                width: 100%;
            }

            .pagination {
                flex-wrap: wrap;
                gap: 5px;
            }

            .pagination a,
            .pagination span {
                padding: 8px 12px;
                font-size: 14px;
            }

            .toast {
                right: 10px;
                left: 10px;
                bottom: 10px;
            }

            .modal-content {
                padding: 30px 20px;
            }

            .products-header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="products.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="DecorHub Logo" class="navbar-logo">
                <h2>DecorHub</h2>
    </a>
            <div class="navbar-links">
                <?php if($is_logged_in): ?>
                    <span class="user-info">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="products.php">Products</a>
                    <a href="cart.php" class="cart-badge">
                        Cart
                        <?php if($cart_count > 0): ?>
                            <span class="badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="orders.php">My Orders</a>
                    <a href="profile.php">Profile</a>
                    <a href="../includes/logout.php">Logout</a>
                <?php else: ?>
                    <a href="products.php">Products</a>
                    <a href="login.php">Login</a>
                    <a href="register.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Search Section -->
        <div class="search-section">
            <form method="GET" action="">
                <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
                <input type="hidden" name="style" value="<?php echo $style_filter; ?>">
                <div class="search-bar">
                    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">🔍 Search</button>
                </div>
            </form>
        </div>

        <!-- Category Tabs Section -->
        <div class="category-tabs-section">
            <div class="category-tabs">
                <a href="products.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo ($category_filter == 0 && $style_filter == 0) ? 'active' : ''; ?>">
                    All Products <span class="count">(<?php echo $all_products_count; ?>)</span>
                </a>
                <?php 
                $room_categories->data_seek(0);
                while($room = $room_categories->fetch_assoc()): 
                    $params = [];
                    if($search) $params['search'] = $search;
                    $params['category'] = $room['category_id'];
                    $query_string = http_build_query($params);
                ?>
                    <a href="?<?php echo $query_string; ?>" 
                       class="category-tab <?php echo ($category_filter == $room['category_id'] && $style_filter == 0) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($room['category_name']); ?> 
                        <span class="count">(<?php echo $room['product_count']; ?>)</span>
                    </a>
                <?php endwhile; ?>
                <?php 
                $style_categories->data_seek(0);
                while($style = $style_categories->fetch_assoc()): 
                    $params = [];
                    if($search) $params['search'] = $search;
                    $params['style'] = $style['category_id'];
                    $query_string = http_build_query($params);
                ?>
                    <a href="?<?php echo $query_string; ?>" 
                       class="category-tab <?php echo ($style_filter == $style['category_id'] && $category_filter == 0) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($style['category_name']); ?> 
                        <span class="count">(<?php echo $style['product_count']; ?>)</span>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Products Grid -->
        <?php if($products_result && $products_result->num_rows > 0): ?>
            <div class="products-grid">
                <?php while($product = $products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if($product['image_url']): ?>
                                <img src="../uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                            <?php else: ?>
                                🖼️
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p class="product-category">
                                <?php 
                                if($product['style_name']) {
                                     echo htmlspecialchars($product['style_name']); 
                                }else
                                {
                                    echo htmlspecialchars($product['category_name']);
                                }
                                 ?>
                            </p>
                            <div class="product-price">Rs. <?php echo number_format($product['price'], 2); ?></div>
                            
                            <div class="product-stock <?php echo $product['stock_quantity'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                                <?php if($product['stock_quantity'] > 0): ?>
                                    ✓ <?php echo $product['stock_quantity']; ?> in stock
                                <?php else: ?>
                                    ✗ Out of stock
                                <?php endif; ?>
                            </div>

                            <div class="product-actions">
                                <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" class="btn btn-secondary">View Details</a>
                                <?php if($product['stock_quantity'] > 0): ?>
                                    <?php if($is_logged_in): ?>
                                        <button class="btn btn-primary" onclick="addToCart(<?php echo $product['product_id']; ?>)">🛒 Add</button>
                                    <?php else: ?>
                                        <button class="btn btn-primary" onclick="showLoginModal()">🛒 Add</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-primary" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    // base URL for pagination
                    $base_params = [];
                    if($search) $base_params['search'] = $search;
                    if($category_filter > 0) $base_params['category'] = $category_filter;
                    if($style_filter > 0) $base_params['style'] = $style_filter;
                    
                    // Previous button
                    if($current_page > 1):
                        $prev_params = $base_params;
                        $prev_params['page'] = $current_page - 1;
                    ?>
                        <a href="?<?php echo http_build_query($prev_params); ?>">← Previous</a>
                    <?php else: ?>
                        <span class="disabled">← Previous</span>
                    <?php endif; ?>

                    <?php
                    // Page numbers
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);
                    
                    // First page
                    if($start_page > 1):
                        $first_params = $base_params;
                        $first_params['page'] = 1;
                    ?>
                        <a href="?<?php echo http_build_query($first_params); ?>">1</a>
                        <?php if($start_page > 2): ?>
                            <span>...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php
                    // Page numbers
                    for($i = $start_page; $i <= $end_page; $i++):
                        if($i == $current_page):
                    ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else:
                        $page_params = $base_params;
                        $page_params['page'] = $i;
                    ?>
                        <a href="?<?php echo http_build_query($page_params); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                    <?php endfor; ?>

                    <?php
                    // Last page
                    if($end_page < $total_pages):
                        if($end_page < $total_pages - 1):
                    ?>
                        <span>...</span>
                    <?php endif;
                        $last_params = $base_params;
                        $last_params['page'] = $total_pages;
                    ?>
                        <a href="?<?php echo http_build_query($last_params); ?>"><?php echo $total_pages; ?></a>
                    <?php endif; ?>

                    <?php
                    // Next button
                    if($current_page < $total_pages):
                        $next_params = $base_params;
                        $next_params['page'] = $current_page + 1;
                    ?>
                        <a href="?<?php echo http_build_query($next_params); ?>">Next →</a>
                    <?php else: ?>
                        <span class="disabled">Next →</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-products">
                <h3>No products found</h3>
                <p>Try adjusting your search or filters</p>
                <a href="products.php" class="btn btn-primary" style="margin-top: 20px; display: inline-block;">View All Products</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeLoginModal()">×</button>
            <div class="modal-header">
                <h2>🔒 Login Required</h2>
                <p>Please login or create an account to add items to your cart</p>
            </div>
            <div class="modal-buttons">
                <a href="login.php?redirect=<?php echo urlencode('products.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '')); ?>" class="modal-btn modal-btn-primary">
                    Login to Continue
                </a>
                <a href="register.php?redirect=<?php echo urlencode('products.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '')); ?>" class="modal-btn modal-btn-secondary">
                    Create New Account
                </a>
                <button onclick="closeLoginModal()" class="modal-btn modal-btn-secondary">
                    Continue Browsing
                </button>
            </div>
        </div>
    </div>

    <!-- Toast notification -->
    <div class="toast" id="toast">
        <span id="toast-message"></span>
        <button onclick="hideToast()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #999;">×</button>
    </div>

    <script>
        const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;

        function handleAddToCart(productId) {
            if (!isLoggedIn) {
                showLoginModal();
                return;
            }
            addToCart(productId);
        }

        function addToCart(productId) {
            fetch('../ajax/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast(data.message || 'Product added to cart!', 'success');
                    // Refresh page to update cart count
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast(data.message || 'Could not add to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'error');
            });
        }

        function showLoginModal() {
            const modal = document.getElementById('loginModal');
            modal.classList.add('show');
        }

        function closeLoginModal() {
            const modal = document.getElementById('loginModal');
            modal.classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('loginModal');
            if (event.target == modal) {
                closeLoginModal();
            }
        }

        function showToast(message, type) {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            
            toastMessage.textContent = message;
            toast.className = 'toast show ' + type;
            
            setTimeout(() => {
                hideToast();
            }, 3000);
        }

        function hideToast() {
            const toast = document.getElementById('toast');
            toast.classList.remove('show');
        }
    </script>
</body>
</html>