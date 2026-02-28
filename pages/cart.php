<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth_check.php';
// Get cart count
$user_id = $_SESSION['user_id'];
$cart_count_result = $conn->query("SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id");
$cart_count = $cart_count_result->fetch_assoc()['count'];

$user_id = $_SESSION['user_id'];

// Get cart items
$stmt = $conn->prepare("
    SELECT c.*, p.product_name, p.price, p.image_url, p.stock_quantity
    FROM cart c
    JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ?
    ORDER BY c.added_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart_items = $result->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}


$page_title = "Shopping Cart";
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            color: #333;
            font-size: 32px;
        }

        .select-all-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .select-all-container input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .select-all-container label {
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .cart-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .cart-items {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .cart-item {
            display: grid;
            grid-template-columns: auto 120px 1fr auto;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            align-items: center;
            transition: background 0.3s ease;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item.selected {
            background: #f8f9ff;
        }

        .item-checkbox {
            display: flex;
            align-items: center;
        }

        .item-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .item-image {
            width: 120px;
            height: 120px;
            background: #f9f9f9;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .item-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .no-image {
            font-size: 48px;
            color: #ddd;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .item-price {
            font-size: 20px;
            color: #000000ff;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .quantity-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px;
            font-size: 16px;
        }

        .item-actions {
            text-align: right;
        }

        .item-total {
            font-size: 22px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }

        .remove-btn {
            background: #ff4757;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .remove-btn:hover {
            background: #ee5a6f;
        }

        .cart-summary {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .cart-summary h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 16px;
        }

        .summary-row.total {
            border-top: 2px solid #f0f0f0;
            margin-top: 15px;
            padding-top: 15px;
            font-size: 20px;
            font-weight: 700;
            color: #000000ff;
        }

        .checkout-btn {
            width: 100%;
            padding: 15px;
            background-color: #ebb47aff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: transform 0.3s ease;
        }

        .checkout-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .checkout-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .continue-shopping {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #f7e2b8ff 0%, #f9f2e0ff 100%);
            color: #333;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: background 0.3s ease;
        }

        .continue-shopping:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-cart-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }

        .empty-cart h2 {
            color: #666;
            margin-bottom: 15px;
        }

        .empty-cart p {
            color: #999;
            margin-bottom: 30px;
        }

        .stock-warning {
            color: #ff4757;
            font-size: 14px;
            margin-top: 5px;
        }

        .selection-info {
            background: #e3f2fd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            font-size: 14px;
            color: #1976d2;
        }

        @media (max-width: 968px) {
            .cart-content {
                grid-template-columns: 1fr;
            }

            .cart-summary {
                position: static;
            }

            .cart-item {
                grid-template-columns: auto 1fr;
                gap: 15px;
            }

            .item-image {
                grid-column: 2;
                grid-row: 1;
            }

            .item-details {
                grid-column: 2;
                grid-row: 2;
            }

            .item-actions {
                grid-column: 2;
                grid-row: 3;
                text-align: left;
            }

            .item-checkbox {
                grid-column: 1;
                grid-row: 1 / 4;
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
            <h1>🛒 Shopping Cart</h1>
            <?php if (!empty($cart_items)): ?>
                <div class="select-all-container">
                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                    <label for="selectAll">Select All</label>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="cart-items">
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h2>Your cart is empty</h2>
                    <p>Add some products to your cart to see them here</p>
                    <a href="products.php" class="checkout-btn" style="max-width: 300px; margin: 0 auto;">Browse Products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-content">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-cart-id="<?php echo $item['cart_id']; ?>" data-price="<?php echo $item['price']; ?>" data-quantity="<?php echo $item['quantity']; ?>">
                            <div class="item-checkbox">
                                <input type="checkbox" class="item-select" onchange="updateSummary()">
                            </div>

                            <div class="item-image">
                                <?php if($item['image_url']): ?>
                                    <img src="../uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">🖼️</div>
                                <?php endif; ?>
                            </div>

                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-price">Rs. <?php echo number_format($item['price'], 2); ?></div>
                                
                                <div class="quantity-controls">
                                    <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['cart_id']; ?>, -1)">−</button>
                                    <input type="number" 
                                           class="quantity-input" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" 
                                           max="<?php echo $item['stock_quantity']; ?>"
                                           onchange="updateQuantityInput(<?php echo $item['cart_id']; ?>, this.value)">
                                    <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['cart_id']; ?>, 1)">+</button>
                                </div>

                                <?php if($item['quantity'] > $item['stock_quantity']): ?>
                                    <div class="stock-warning">⚠️ Only <?php echo $item['stock_quantity']; ?> in stock</div>
                                <?php endif; ?>
                            </div>

                            <div class="item-actions">
                                <div class="item-total">Rs. <?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                                <button class="remove-btn" onclick="removeFromCart(<?php echo $item['cart_id']; ?>)">🗑️ Remove</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h2>Order Summary</h2>
                    
                    <div class="selection-info">
                        <span id="selectedCount">0</span> item(s) selected
                    </div>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="summarySubtotal">Rs. 0.00</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>RS. 250.00</span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="summaryTotal">Rs. 0.00</span>
                    </div>

                    <button class="checkout-btn" id="checkoutBtn" onclick="proceedToCheckout()" disabled>Proceed to Checkout</button>
                    <a href="products.php" class="continue-shopping">Continue Shopping</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Save selected items to sessionStorage
        function saveSelectedItems() {
            const selectedItems = [];
            document.querySelectorAll('.item-select:checked').forEach(checkbox => {
                const cartId = checkbox.closest('.cart-item').dataset.cartId;
                selectedItems.push(cartId);
            });
            sessionStorage.setItem('selectedCartItems', JSON.stringify(selectedItems));
        }

        // Restore selected items from sessionStorage
        function restoreSelectedItems() {
            const savedItems = sessionStorage.getItem('selectedCartItems');
            if (savedItems) {
                const selectedItems = JSON.parse(savedItems);
                selectedItems.forEach(cartId => {
                    const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
                    if (cartItem) {
                        const checkbox = cartItem.querySelector('.item-select');
                        checkbox.checked = true;
                        cartItem.classList.add('selected');
                    }
                });
                updateSummary();
            }
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.item-select');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
                const cartItem = checkbox.closest('.cart-item');
                if(selectAll.checked) {
                    cartItem.classList.add('selected');
                } else {
                    cartItem.classList.remove('selected');
                }
            });
            
            updateSummary();
            saveSelectedItems();
        }

        function updateSummary() {
            const checkboxes = document.querySelectorAll('.item-select:checked');
            const shippingFee = 250;
            let subtotal = 0;
            let count = 0;
            
            checkboxes.forEach(checkbox => {
                const cartItem = checkbox.closest('.cart-item');
                const price = parseFloat(cartItem.dataset.price);
                const quantity = parseInt(cartItem.dataset.quantity);
                subtotal += price * quantity;
                count++;
                
                cartItem.classList.add('selected');
            });
            
            // Remove selected class from unchecked items
            document.querySelectorAll('.item-select:not(:checked)').forEach(checkbox => {
                checkbox.closest('.cart-item').classList.remove('selected');
            });
            
            const total = count > 0 ? subtotal + shippingFee : 0;
            
            document.getElementById('selectedCount').textContent = count;
            document.getElementById('summarySubtotal').textContent = 'Rs. ' + subtotal.toFixed(2);
            document.getElementById('summaryTotal').textContent = 'Rs. ' + total.toFixed(2);
            
            const checkoutBtn = document.getElementById('checkoutBtn');
            if(count > 0) {
                checkoutBtn.disabled = false;
            } else {
                checkoutBtn.disabled = true;
            }
            
            // Update "Select All" checkbox state
            const allCheckboxes = document.querySelectorAll('.item-select');
            const selectAllCheckbox = document.getElementById('selectAll');
            selectAllCheckbox.checked = allCheckboxes.length === checkboxes.length && allCheckboxes.length > 0;
            
            // Save selection
            saveSelectedItems();
        }

        function updateQuantity(cartId, change) {
            const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
            const input = cartItem.querySelector('.quantity-input');
            const newQuantity = parseInt(input.value) + change;
            
            if (newQuantity < 1) return;
            if (newQuantity > parseInt(input.max)) {
                alert('Cannot add more items. Stock limit reached.');
                return;
            }
            
            updateCart(cartId, newQuantity);
        }

        function updateQuantityInput(cartId, quantity) {
            quantity = parseInt(quantity);
            if (quantity < 1) quantity = 1;
            updateCart(cartId, quantity);
        }

        function updateCart(cartId, quantity) {
            // Save current selections before reload
            saveSelectedItems();
            
            fetch('../ajax/update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `cart_id=${cartId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Could not update cart'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        function removeFromCart(cartId) {
            if (!confirm('Are you sure you want to remove this item?')) return;
            
            // Save current selections before reload
            saveSelectedItems();
            
            fetch('../ajax/remove_from_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `cart_id=${cartId}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Could not remove item'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        function proceedToCheckout() {
            const selectedItems = [];
            document.querySelectorAll('.item-select:checked').forEach(checkbox => {
                const cartId = checkbox.closest('.cart-item').dataset.cartId;
                selectedItems.push(cartId);
            });
            
            if(selectedItems.length === 0) {
                alert('Please select at least one item to checkout');
                return;
            }
            
            // Clear saved selections since we're going to checkout
            sessionStorage.removeItem('selectedCartItems');
            
            // Store selected items and pass as URL parameter
            window.location.href = 'checkout.php?items=' + selectedItems.join(',');
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Restore previously selected items
            restoreSelectedItems();
        });
    </script>
</body>
</html>