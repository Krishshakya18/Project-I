<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Get selected cart items from session storage (passed from cart.php)
$selected_cart_ids = isset($_GET['items']) ? explode(',', $_GET['items']) : [];

// Validate cart IDs are numeric
$selected_cart_ids = array_filter($selected_cart_ids, function($id) {
    return is_numeric($id) && intval($id) > 0;
});
$selected_cart_ids = array_map('intval', $selected_cart_ids);

// If no valid items selected, redirect to cart
if (empty($selected_cart_ids)) {
    $_SESSION['error'] = "No items selected for checkout!";
    header('Location: cart.php');
    exit();
}

// Get user information
$user_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_info = $user_stmt->get_result()->fetch_assoc();

if (!$user_info) {
    $_SESSION['error'] = "User information not found!";
    header('Location: cart.php');
    exit();
}

$first_name = $user_info['first_name'] ?? '';
$last_name = $user_info['last_name'] ?? '';

// Get selected cart items with product details
$placeholders = str_repeat('?,', count($selected_cart_ids) - 1) . '?';
$stmt = $conn->prepare("
    SELECT c.*, p.product_name, p.price, p.image_url, p.stock_quantity
    FROM cart c
    JOIN products p ON c.product_id = p.product_id
    WHERE c.cart_id IN ($placeholders) AND c.user_id = ?
");

$types = str_repeat('i', count($selected_cart_ids)) . 'i';
$params = array_merge($selected_cart_ids, [$user_id]);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$checkout_items = $result->fetch_all(MYSQLI_ASSOC);

// Verify items exist and belong to user
if (empty($checkout_items)) {
    $_SESSION['error'] = "Selected items not found or do not belong to you!";
    header('Location: cart.php');
    exit();
}

// Check stock availability for all items
$stock_errors = [];
foreach ($checkout_items as $item) {
    if ($item['quantity'] > $item['stock_quantity']) {
        $stock_errors[] = "{$item['product_name']} (Available: {$item['stock_quantity']}, Requested: {$item['quantity']})";
    }
}

if (!empty($stock_errors)) {
    $_SESSION['error'] = "Insufficient stock for: " . implode(", ", $stock_errors);
    header('Location: cart.php');
    exit();
}

// Calculate totals
$subtotal = 0;
$total_items = 0;
foreach ($checkout_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}

$shipping_fee = 250;
$total = $subtotal + $shipping_fee;

$page_title = "Checkout";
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
            color: white;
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header h1 {
            color: #333;
            font-size: 32px;
        }

        .breadcrumb {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-top: 10px;
            color: #666;
            font-size: 14px;
        }

        .breadcrumb a {
            color: #ebb47aff;
            text-decoration: none;
        }

        .checkout-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
        }

        .checkout-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #ebb47aff;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .payment-method {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #ebb47aff;
            border-radius: 8px;
            background: #fef9f3;
        }

        .payment-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }

        .payment-icon {
            font-size: 24px;
        }

        .payment-details {
            flex: 1;
        }

        .payment-name {
            font-weight: 600;
            color: #333;
        }

        .payment-description {
            font-size: 13px;
            color: #666;
        }

        .order-summary {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 20px;
        }

        .order-summary h2 {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-image {
            width: 60px;
            height: 60px;
            background: #f9f9f9;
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
            font-size: 14px;
            margin-bottom: 5px;
        }

        .order-item-price {
            color: #666;
            font-size: 13px;
        }

        .order-item-quantity {
            color: #999;
            font-size: 13px;
        }

        .summary-totals {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 15px;
        }

        .summary-row.total {
            font-size: 20px;
            font-weight: 700;
            color: #000000ff;
            padding-top: 15px;
            margin-top: 10px;
            border-top: 2px solid #f0f0f0;
        }

        .place-order-btn {
            width: 100%;
            padding: 16px;
            background-color: #ebb47aff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s ease;
        }

        .place-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .place-order-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .back-to-cart {
            width: 100%;
            padding: 12px;
            background: transparent;
            color: #666;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: all 0.3s ease;
        }

        .back-to-cart:hover {
            border-color: #ebb47aff;
            color: #ebb47aff;
        }

        .required {
            color: #ff4757;
        }

        .error-message {
            color: #ff4757;
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-danger {
            background: #ffe6e6;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        @media (max-width: 968px) {
            .checkout-content {
                grid-template-columns: 1fr;
            }

            .order-summary {
                position: static;
                order: -1;
            }

            .form-row {
                grid-template-columns: 1fr;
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
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="../includes/logout.php">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>🛍️ Checkout</h1>
            <div class="breadcrumb">
                <a href="products.php">Products</a>
                <span>›</span>
                <a href="cart.php">Cart</a>
                <span>›</span>
                <span>Checkout</span>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                ❌ <?php echo htmlspecialchars($_SESSION['error']); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                ✅ <?php echo htmlspecialchars($_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <form id="checkoutForm" method="POST" action="process_order.php">
            <div class="checkout-content">
                <div class="checkout-main">
                    <!-- Shipping Information -->
                    <div class="checkout-section">
                        <div class="section-title">
                            📦 Shipping Information
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>First Name <span class="required">*</span></label>
                                <input type="text" name="first_name" id="first_name" 
                                       value="<?php echo htmlspecialchars($first_name); ?>" 
                                       required minlength="2" maxlength="50"
                                       pattern="[A-Za-z\s]+"
                                       title="First name should contain only letters (no numbers)">
                                <span class="error-message" id="first_name_error">Please enter a valid first name (letters only, 2-50 characters)</span>
                            </div>
                            
                            <div class="form-group">
                                <label>Last Name <span class="required">*</span></label>
                                <input type="text" name="last_name" id="last_name" 
                                       value="<?php echo htmlspecialchars($last_name); ?>" 
                                       required minlength="2" maxlength="50"
                                       pattern="[A-Za-z\s]+"
                                       title="Last name should contain only letters (no numbers)">
                                <span class="error-message" id="last_name_error">Please enter a valid last name (letters only, 2-50 characters)</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="tel" name="phone" id="phone" 
                                   value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>" 
                                   placeholder="98XXXXXXXX or +977-98XXXXXXXX" 
                                   required minlength="10" maxlength="15"
                                   pattern="(\+977[-\s]?)?[0-9]{10}"
                                   title="Enter valid Nepal phone number">
                            <span class="error-message" id="phone_error">Please enter a valid 10-digit phone number</span>
                        </div>

                        <div class="form-group">
                            <label>Email Address <span class="required">*</span></label>
                            <input type="email" name="email" id="email" 
                                   value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" 
                                   required maxlength="100"
                                   title="Enter valid email address">
                            <span class="error-message" id="email_error">Please enter a valid email address</span>
                        </div>

                        <div class="form-group">
                            <label>Street Address <span class="required">*</span></label>
                            <input type="text" name="address" id="address" 
                                   placeholder="House number and street name" 
                                   required minlength="5" maxlength="200"
                                   title="Enter your complete street address">
                            <span class="error-message" id="address_error">Please enter your complete address (min 5 characters)</span>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City <span class="required">*</span></label>
                                <input type="text" name="city" id="city" 
                                       value="Kathmandu" 
                                       required minlength="2" maxlength="50"
                                       pattern="[A-Za-z\s]+"
                                       title="City name should contain only letters">
                                <span class="error-message" id="city_error">Please enter a valid city name</span>
                            </div>
                            
                            <div class="form-group">
                                <label>Postal Code</label>
                                <input type="text" name="postal_code" id="postal_code" 
                                       placeholder="44600" maxlength="10"
                                       pattern="[0-9]{5,10}"
                                       title="Enter 5-10 digit postal code">
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <div class="section-title">
                            💳 Payment Method
                        </div>
                        
                        <div class="payment-method">
                            <div class="payment-option">
                                <div class="payment-info">
                                    <div class="payment-icon">💵</div>
                                    <div class="payment-details">
                                        <div class="payment-name">Cash on Delivery</div>
                                        <div class="payment-description">Pay with cash upon delivery</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden fields -->
                    <?php foreach ($checkout_items as $item): ?>
                        <input type="hidden" name="cart_items[]" value="<?php echo $item['cart_id']; ?>">
                    <?php endforeach; ?>
                    
                    <input type="hidden" name="payment_method" value="cod">
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    
                    <div class="order-items">
                        <?php foreach ($checkout_items as $item): ?>
                            <div class="order-item">
                                <div class="order-item-image">
                                    <?php if($item['image_url']): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                    <?php else: ?>
                                        <div style="font-size: 24px;">🖼️</div>
                                    <?php endif; ?>
                                </div>
                                <div class="order-item-details">
                                    <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                    <div class="order-item-price">Rs. <?php echo number_format($item['price'], 2); ?></div>
                                    <div class="order-item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal (<?php echo $total_items; ?> items)</span>
                            <span>Rs. <?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span>Rs. <?php echo number_format($shipping_fee, 2); ?></span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total</span>
                            <span>Rs. <?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>

                    <button type="submit" class="place-order-btn" id="placeOrderBtn">Place Order</button>
                    <a href="cart.php" class="back-to-cart">← Back to Cart</a>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Form validation and submission
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            const errors = [];
            
            // Validate first name
            const firstName = document.getElementById('first_name');
            const firstNameError = document.getElementById('first_name_error');
            const namePattern = /^[A-Za-z\s]{2,50}$/;
            
            if (!firstName.value.trim()) {
                firstNameError.textContent = 'First name is required';
                firstNameError.style.display = 'block';
                firstName.style.borderColor = '#ff4757';
                isValid = false;
            } else if (!namePattern.test(firstName.value.trim())) {
                firstNameError.textContent = 'First name should contain only letters, no numbers (2-50 characters)';
                firstNameError.style.display = 'block';
                firstName.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate last name
            const lastName = document.getElementById('last_name');
            const lastNameError = document.getElementById('last_name_error');
            
            if (!lastName.value.trim()) {
                lastNameError.textContent = 'Last name is required';
                lastNameError.style.display = 'block';
                lastName.style.borderColor = '#ff4757';
                isValid = false;
            } else if (!namePattern.test(lastName.value.trim())) {
                lastNameError.textContent = 'Last name should contain only letters, no numbers (2-50 characters)';
                lastNameError.style.display = 'block';
                lastName.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate phone
            const phone = document.getElementById('phone');
            const phoneError = document.getElementById('phone_error');
            const phonePattern = /^(\+977[-\s]?)?[0-9]{10}$/;
            const cleanPhone = phone.value.replace(/[-\s]/g, '');
            
            if (!phone.value.trim()) {
                phoneError.textContent = 'Phone number is required';
                phoneError.style.display = 'block';
                phone.style.borderColor = '#ff4757';
                isValid = false;
            } else if (!phonePattern.test(phone.value)) {
                phoneError.textContent = 'Enter valid 10-digit Nepal phone number';
                phoneError.style.display = 'block';
                phone.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate email
            const email = document.getElementById('email');
            const emailError = document.getElementById('email_error');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!email.value.trim()) {
                emailError.textContent = 'Email address is required';
                emailError.style.display = 'block';
                email.style.borderColor = '#ff4757';
                isValid = false;
            } else if (!emailPattern.test(email.value)) {
                emailError.textContent = 'Please enter a valid email address';
                emailError.style.display = 'block';
                email.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate address
            const address = document.getElementById('address');
            const addressError = document.getElementById('address_error');
            
            if (!address.value.trim()) {
                addressError.textContent = 'Street address is required';
                addressError.style.display = 'block';
                address.style.borderColor = '#ff4757';
                isValid = false;
            } else if (address.value.trim().length < 5) {
                addressError.textContent = 'Address must be at least 5 characters';
                addressError.style.display = 'block';
                address.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate city
            const city = document.getElementById('city');
            const cityError = document.getElementById('city_error');
            const cityPattern = /^[A-Za-z\s]{2,50}$/;
            
            if (!city.value.trim()) {
                cityError.textContent = 'City is required';
                cityError.style.display = 'block';
                city.style.borderColor = '#ff4757';
                isValid = false;
            } else if (!cityPattern.test(city.value.trim())) {
                cityError.textContent = 'City should contain only letters';
                cityError.style.display = 'block';
                city.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            // Validate postal code (optional but if provided, must be valid)
            const postalCode = document.getElementById('postal_code');
            const postalPattern = /^[0-9]{5,10}$/;
            
            if (postalCode.value.trim() && !postalPattern.test(postalCode.value.trim())) {
                alert('Postal code must be 5-10 digits');
                postalCode.style.borderColor = '#ff4757';
                isValid = false;
            }
            
            if (!isValid) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            
            // Disable submit button to prevent double submission
            const submitBtn = document.getElementById('placeOrderBtn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
            
            // Submit form
            this.submit();
        });

        // Clear error on input
        document.querySelectorAll('input, textarea').forEach(field => {
            field.addEventListener('input', function() {
                const error = document.getElementById(this.id + '_error');
                if (error) {
                    error.style.display = 'none';
                    this.style.borderColor = '#ddd';
                }
            });
        });
    </script>
</body>
</html>