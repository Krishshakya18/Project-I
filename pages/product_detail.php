<?php
// Check if session is already started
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

// Get product ID
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($product_id == 0) {
    header("Location: products.php");
    exit();
}

// Get product details - Updated query based on DB structure
$stmt = $conn->prepare("SELECT p.*, c.category_name, s.category_name as style_name 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.category_id 
                        LEFT JOIN categories s ON p.style_id = s.category_id 
                        WHERE p.product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();

$page_title = $product['product_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - DecorHub</title>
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
            background-color: #ff4444;
            color: white;
            border-radius: 50%;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
            padding: 2px 8px;
        }

        .user-info {
            font-size: 14px;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .breadcrumb {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .breadcrumb a {
            color: #ebb47aff;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .product-detail {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .product-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .product-image-section {
            background: #f9f9f9;
            border-radius: 20px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 400px;
        }

        .product-image-section img {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 10px;
        }

        .no-image {
            font-size: 120px;
            color: #ddd;
        }

        .product-info-section h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 15px;
        }

        .product-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
            flex-wrap: wrap;
        }

        .product-meta span {
            background: #f0f0f0;
            padding: 5px 12px;
            border-radius: 5px;
        }

        .product-price {
            font-size: 36px;
            font-weight: bold;
            color: #ebb47aff;
            margin-bottom: 20px;
        }

        .product-stock {
            padding: 8px 15px;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 20px;
            font-weight: 600;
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
            gap: 15px;
            margin-bottom: 30px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
            flex: 1;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f7e2b8ff 0%, #f9f2e0ff 100%);
            color: #333;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .product-info-table {
            margin-top: 30px;
            border-top: 2px solid #f0f0f0;
            padding-top: 30px;
        }

        .product-info-table h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-label {
            font-weight: 600;
            color: #333;
            min-width: 150px;
        }

        .info-value {
            color: #666;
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
            position: relative;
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
            from { opacity: 0; }
            to { opacity: 1; }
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

        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: 1fr;
            }

            .navbar-content {
                flex-direction: column;
                gap: 15px;
            }

            .product-detail {
                padding: 20px;
            }

            .product-actions {
                flex-direction: column;
            }

            .product-meta {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="products.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="Decorhub Logo" class="navbar-logo">
                <h2>DecorHub</h2>
            </a>

            <div class="navbar-links">
                <?php if($is_logged_in): ?>
                    <span class="user-info">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="products.php">Products</a>
                    <a href="cart.php">Cart <?php if($cart_count > 0): ?><span class="cart-badge"><?php echo $cart_count; ?></span><?php endif; ?></a>
                    <a href="orders.php">My Orders</a>
                    <a href="profile.php">Profile</a>
                    <a href="../includes/logout.php">Logout</a>
                <?php else: ?>
                    <a href="products.php">Products</a>
                    <a href="../pages/login.php">Login</a>
                    <a href="../pages/register.php">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="breadcrumb">
            <a href="products.php">Products</a> / 
            <a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> / 
            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
        </div>

        <div class="product-detail">
            <div class="product-grid">
                <div class="product-image-section">
                    <?php if($product['image_url']): ?>
                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                    <?php else: ?>
                        <div class="no-image">🖼️</div>
                    <?php endif; ?>
                </div>

                <div class="product-info-section">
                    <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>

                    <div class="product-meta">
                        <?php if($product['style_name']) : ?>
                            <span>🎨 <?php echo htmlspecialchars($product['style_name']); ?></span>
                        <?php else : ?>
                            <span>📂 <?php echo htmlspecialchars($product['category_name']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="product-price">Rs. <?php echo number_format($product['price'], 2); ?></div>

                    <div class="product-stock <?php echo $product['stock_quantity'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                        <?php if($product['stock_quantity'] > 0): ?>
                            ✓ In Stock (<?php echo $product['stock_quantity']; ?> available)
                        <?php else: ?>
                            ✗ Out of Stock
                        <?php endif; ?>
                    </div>

                    <div class="product-actions">
                        <?php if($product['stock_quantity'] > 0): ?>
                            <?php if($is_logged_in): ?>
                                <button class="btn btn-primary" onclick="addToCart(<?php echo $product['product_id']; ?>)">🛒 Add to Cart</button>
                            <?php else: ?>
                                <button class="btn btn-primary" onclick="showLoginModal()">🛒 Add to Cart</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn btn-primary" disabled>Out of Stock</button>
                        <?php endif; ?>
                        <a href="products.php" class="btn btn-secondary">← Back to Products</a>
                    </div>

                    <div class="product-info-table">
                        <h3>Product Information</h3>
                        <div class="info-row">
                            <div class="info-label">Product ID:</div>
                            <div class="info-value">#<?php echo $product['product_id']; ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Category:</div>
                            <div class="info-value"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        </div>
                        <?php if($product['style_name']): ?>
                        <div class="info-row">
                            <div class="info-label">Style:</div>
                            <div class="info-value"><?php echo htmlspecialchars($product['style_name']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <div class="info-label">Price:</div>
                            <div class="info-value">Rs. <?php echo number_format($product['price'], 2); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Availability:</div>
                            <div class="info-value">
                                <?php echo $product['stock_quantity'] > 0 ? 
                                    $product['stock_quantity'] . ' units in stock' : 
                                    'Currently unavailable'; ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Added:</div>
                            <div class="info-value"><?php echo date('F j, Y', strtotime($product['created_at'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Last Updated:</div>
                            <div class="info-value"><?php echo date('F j, Y', strtotime($product['updated_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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
                <a href="login.php?redirect=<?php echo urlencode('product_detail.php?id=' . $product_id); ?>" class="modal-btn modal-btn-primary">
                    Login to Continue
                </a>
                <a href="register.php?redirect=<?php echo urlencode('product_detail.php?id=' . $product_id); ?>" class="modal-btn modal-btn-secondary">
                    Create New Account
                </a>
                <button onclick="closeLoginModal()" class="modal-btn modal-btn-secondary">
                    Continue Browsing
                </button>
            </div>
        </div>
    </div>

    <script>
        const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;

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
                    if(confirm('Product added to cart! Go to cart now?')) {
                        window.location.href = 'cart.php';
                    } else {
                        location.reload();
                    }
                } else {
                    alert('Error: ' + (data.message || 'Could not add to cart'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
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
    </script>
</body>
</html>