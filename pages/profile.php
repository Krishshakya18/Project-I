<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        
        // Validation errors array
        $errors = [];
        
        // Validate first name
        if (empty($first_name)) {
            $errors[] = 'First name is required';
        } elseif (!preg_match('/^[A-Za-z\s]{2,50}$/', $first_name)) {
            $errors[] = 'First name should contain only letters (2-50 characters)';
        }
        
        // Validate last name
        if (empty($last_name)) {
            $errors[] = 'Last name is required';
        } elseif (!preg_match('/^[A-Za-z\s]{2,50}$/', $last_name)) {
            $errors[] = 'Last name should contain only letters (2-50 characters)';
        }
        
        // Validate email
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email must be less than 100 characters';
        }
        
        // Validate phone (optional but if provided, must be valid)
        if (!empty($phone)) {
            if (!preg_match('/^(\+977[-\s]?)?[0-9]{10}$/', $phone)) {
                $errors[] = 'Please enter a valid 10-digit Nepal phone number';
            }
        }
        
        // Validate address (optional but if provided, must be valid)
        if (!empty($address) && strlen($address) > 500) {
            $errors[] = 'Address must be less than 500 characters';
        }
        
        // If no validation errors, proceed with update
        if (empty($errors)) {
            // Check if email already exists (for other users)
            $email_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $email_check->bind_param("si", $email, $user_id);
            $email_check->execute();
            $result = $email_check->get_result();
            
            if ($result->num_rows > 0) {
                $message = 'Email already in use by another account';
                $message_type = 'error';
            } else {
                // Update user information
                $update_stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?");
                $update_stmt->bind_param("sssssi", $first_name, $last_name, $email, $phone, $address, $user_id);
                
    if ($update_stmt->execute()) {
    $_SESSION['user_name'] = $first_name . ' ' . $last_name;
    $message = 'Profile updated successfully!';
    $message_type = 'success';
                } else {
                    $message = 'Failed to update profile';
                    $message_type = 'error';
                }
            }
        } else {
            $message = implode('<br>', $errors);
            $message_type = 'error';
        }
    }
}

// Get user information
$user_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// If name is empty, use session name as fallback
$user['name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
if (empty($user['name']) && isset($_SESSION['user_name'])) {
    $user['name'] = $_SESSION['user_name'];
}

// Get cart count
$cart_count_query = $conn->query("SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id");
$cart_count = $cart_count_query->fetch_assoc()['count'];

// Get order statistics
$order_stats = $conn->query("SELECT 
    COUNT(*) as total_orders,
    SUM(total_amount) as total_spent
    FROM orders 
    WHERE user_id = $user_id")->fetch_assoc();

// Get recent orders
$recent_orders = $conn->query("SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

$page_title = "My Profile";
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #666;
            font-size: 16px;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .profile-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .profile-section h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #ebb47aff;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #ebb47aff;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(235, 180, 122, 0.3);
        }

        .btn-primary:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: #f5f5f5;
            color: #666;
        }

        .btn-secondary:hover {
            background: #e8e8e8;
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
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .recent-orders {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .recent-orders h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .order-item {
            padding: 20px;
            border: 2px solid #f0f0f0;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .order-item:hover {
            border-color: #ebb47aff;
            box-shadow: 0 2px 10px rgba(235, 180, 122, 0.2);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .order-id {
            font-weight: 600;
            color: #333;
        }

        .order-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .status-shipped {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .order-details {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #666;
        }

        .order-amount {
            font-size: 18px;
            font-weight: bold;
            color: #ebb47aff;
        }

        .no-orders {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .no-orders a {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 30px;
            background-color: #ebb47aff;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .no-orders a:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(235, 180, 122, 0.3);
        }

        .user-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #ebb47aff 0%, #d9a066ff 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            margin: 0 auto 20px;
        }

        @media (max-width: 768px) {
            .navbar-content {
                flex-direction: column;
                gap: 15px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .order-details {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="products.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="Decorhub logo" class="navbar-logo">
                <h2>DecorHub</h2>
            </a>
            <div class="navbar-links">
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
            </div>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?>
            </div>
            <h1 style="text-align: center;">My Profile</h1>
            <p style="text-align: center;">Manage your account information and view your order history</p>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $order_stats['total_orders'] ?? 0; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">Rs. <?php echo number_format($order_stats['total_spent'] ?? 0, 2); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
        </div>

        <div class="profile-grid">
            <div class="profile-section">
                <h2>👤 Profile Information</h2>
                <form method="POST" action="" id="profileForm">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="first_name" 
                               value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" 
                               required minlength="2" maxlength="50"
                               pattern="[A-Za-z\s]+"
                               title="First name should contain only letters">
                        <span class="error-message" id="first_name_error">Please enter a valid first name (letters only, 2-50 characters)</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="last_name" 
                               value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" 
                               required minlength="2" maxlength="50"
                               pattern="[A-Za-z\s]+"
                               title="Last name should contain only letters">
                        <span class="error-message" id="last_name_error">Please enter a valid last name (letters only, 2-50 characters)</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="email" 
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                               required maxlength="100"
                               title="Enter valid email address">
                        <span class="error-message" id="email_error">Please enter a valid email address</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" id="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                               placeholder="98XXXXXXXX or +977-98XXXXXXXX"
                               pattern="(\+977[-\s]?)?[0-9]{10}"
                               title="Enter valid Nepal phone number">
                        <span class="error-message" id="phone_error">Please enter a valid 10-digit Nepal phone number</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Delivery Address</label>
                        <textarea name="address" id="address" 
                                  maxlength="500"
                                  placeholder="Enter your delivery address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">Maximum 500 characters</small>
                    </div>
                    <input type="hidden" name="update_profile" value="1">
                    <button type="submit" name="update_profile" id="updateBtn" class="btn btn-primary">💾 Update Profile</button>
                </form>
            </div>
        </div>

        <div class="recent-orders">
            <h2>📦 Recent Orders</h2>
            <?php if($recent_orders && $recent_orders->num_rows > 0): ?>
                <?php while($order = $recent_orders->fetch_assoc()): ?>
                    <div class="order-item">
                        <div class="order-header">
                            <span class="order-id">Order #<?php echo $order['order_id']; ?></span>
                            <span class="order-status status-<?php echo strtolower($order['order_status']); ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                        <div class="order-details">
                            <span>📅 <?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                            <span class="order-amount">Rs. <?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
                <a href="orders.php" class="btn btn-secondary" style="margin-top: 15px;">View All Orders →</a>
            <?php else: ?>
                <div class="no-orders">
                    <p>📦 You haven't placed any orders yet</p>
                    <a href="products.php">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

<script>
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        // Don't prevent default - let form submit naturally
        
        let isValid = true;
        
        const firstName = document.getElementById('first_name');
        const firstNameError = document.getElementById('first_name_error');
        const namePattern = /^[A-Za-z\s]{2,50}$/;
        
        if (!firstName.value.trim() || !namePattern.test(firstName.value.trim())) {
            firstNameError.style.display = 'block';
            firstName.style.borderColor = '#ff4757';
            isValid = false;
        } else {
            firstNameError.style.display = 'none';
            firstName.style.borderColor = '#e0e0e0';
        }
        
        const lastName = document.getElementById('last_name');
        const lastNameError = document.getElementById('last_name_error');
        
        if (!lastName.value.trim() || !namePattern.test(lastName.value.trim())) {
            lastNameError.style.display = 'block';
            lastName.style.borderColor = '#ff4757';
            isValid = false;
        } else {
            lastNameError.style.display = 'none';
            lastName.style.borderColor = '#e0e0e0';
        }
        
        const email = document.getElementById('email');
        const emailError = document.getElementById('email_error');
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!email.value.trim() || !emailPattern.test(email.value)) {
            emailError.style.display = 'block';
            email.style.borderColor = '#ff4757';
            isValid = false;
        } else {
            emailError.style.display = 'none';
            email.style.borderColor = '#e0e0e0';
        }
        
        const phone = document.getElementById('phone');
        const phoneError = document.getElementById('phone_error');
        const phonePattern = /^(\+977[-\s]?)?[0-9]{10}$/;
        
        if (phone.value.trim() && !phonePattern.test(phone.value)) {
            phoneError.style.display = 'block';
            phone.style.borderColor = '#ff4757';
            isValid = false;
        } else {
            phoneError.style.display = 'none';
            phone.style.borderColor = '#e0e0e0';
        }
        
        if (!isValid) {
            e.preventDefault(); // Only prevent if validation fails
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    document.querySelectorAll('input, textarea').forEach(field => {
        field.addEventListener('input', function() {
            const error = document.getElementById(this.id + '_error');
            if (error) {
                error.style.display = 'none';
                this.style.borderColor = '#e0e0e0';
            }
        });
    });
</script>
</body>
</html>