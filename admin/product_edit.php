<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

$error = '';
$success = '';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    
    $style_id = (!empty($_POST['style_id']) && intval($_POST['style_id']) > 0) 
                ? intval($_POST['style_id']) 
                : null;
    
    $stock_quantity = intval($_POST['stock_quantity']);
    
    if(empty($name) || $price <= 0 || $category_id <= 0) {
        $error = "Please fill all required fields correctly!";
    } else {
        $image_name = $product['image_url'];
        
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['image']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if(!in_array($file_ext, $allowed)) {
                $error = "Only JPG, PNG, GIF, and WEBP images are allowed!";
            } else {
                if(!empty($product['image_url']) && file_exists('../uploads/products/' . $product['image_url'])) {
                    unlink('../uploads/products/' . $product['image_url']);
                }
                
                $image_name = uniqid() . '_' . time() . '.' . $file_ext;
                $upload_path = '../uploads/products/';
                
                if(!file_exists($upload_path)) {
                    mkdir($upload_path, 0777, true);
                }
                
                if(!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path . $image_name)) {
                    $error = "Failed to upload image!";
                }
            }
        }
        
        if(empty($error)) {
            if($style_id === null) {
                $update_stmt = $conn->prepare("UPDATE products SET product_name = ?, price = ?, category_id = ?, style_id = NULL, stock_quantity = ?, image_url = ? WHERE product_id = ?");
                $update_stmt->bind_param("sdiisi", $name, $price, $category_id, $stock_quantity, $image_name, $product_id);
            } else {
                $update_stmt = $conn->prepare("UPDATE products SET product_name = ?, price = ?, category_id = ?, style_id = ?, stock_quantity = ?, image_url = ? WHERE product_id = ?");
                $update_stmt->bind_param("sdiiisi", $name, $price, $category_id, $style_id, $stock_quantity, $image_name, $product_id);
            }
            
            if($update_stmt->execute()) {
                $success = "Product updated successfully!";
                $product['product_name'] = $name;
                $product['price'] = $price;
                $product['category_id'] = $category_id;
                $product['style_id'] = $style_id;
                $product['stock_quantity'] = $stock_quantity;
                $product['image_url'] = $image_name;
            } else {
                $error = "Error updating product: " . $conn->error;
            }
        }
    }
}

$room_categories = [];
$room_result = $conn->query("SELECT category_id, category_name FROM categories WHERE category_type = 'room' ORDER BY category_name ASC");
if($room_result && $room_result->num_rows > 0) {
    while($row = $room_result->fetch_assoc()) {
        $room_categories[] = $row;
    }
}

$style_categories = [];
$style_result = $conn->query("SELECT category_id, category_name FROM categories WHERE category_type = 'style' ORDER BY category_name ASC");
if($style_result && $style_result->num_rows > 0) {
    while($row = $style_result->fetch_assoc()) {
        $style_categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - DecorHub Admin</title>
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
            padding: 20px 0;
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
            max-width: 1000px;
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
            background-color: #ebb47aff;
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .btn-primary {
            background-color: #ebb47aff;
            color: white;
            font-size: 16px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(235, 180, 122, 0.4);
        }

        .form-card {
            background: white;
            border-radius: 10px;
            padding: 40px;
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

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .form-group label .required {
            color: #dc3545;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
            transition: border 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1e3c72;
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .current-image {
            margin-bottom: 15px;
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .current-image p {
            margin-top: 10px;
            color: #666;
            font-size: 14px;
        }

        .image-upload {
            border: 2px dashed #e5e7eb;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .image-upload:hover {
            border-color: #1e3c72;
            background: #f8f9fa;
        }

        .image-upload input[type="file"] {
            display: none;
        }

        .upload-icon {
            font-size: 48px;
            margin-bottom: 10px;
            color: #999;
        }

        .upload-text {
            color: #666;
            font-size: 14px;
        }

        .image-preview {
            margin-top: 20px;
            display: none;
        }

        .image-preview img {
            max-width: 300px;
            max-height: 300px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 25px;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <a href="dashboard.php" class="navbar-brand">
                <img src="../assets/images/Decor.png" alt="Decorhub Logo" class="navbar-logo">
                <h2>Decorhub Admin</h2>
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
            <h2>Edit Product</h2>
            <a href="products.php" class="btn btn-secondary">← Back to Products</a>
        </div>

        <div class="form-card">
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Product Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" required placeholder="Enter product name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="category_id">Room Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Room Category</option>
                            <?php if(!empty($room_categories)): ?>
                                <?php foreach($room_categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category_id']); ?>" 
                                            <?php echo $product['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No room categories available</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="style_id">Style Category</label>
                        <select id="style_id" name="style_id">
                            <option value="0">Select Style</option>
                            <?php if(!empty($style_categories)): ?>
                                <?php foreach($style_categories as $style): ?>
                                    <option value="<?php echo htmlspecialchars($style['category_id']); ?>" 
                                            <?php echo (isset($product['style_id']) && $product['style_id'] == $style['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($style['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="0" disabled>No style categories available</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="price">Price (Rs) <span class="required">*</span></label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required placeholder="0.00" value="<?php echo $product['price']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="stock_quantity">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="stock_quantity" name="stock_quantity" min="0" required placeholder="0" value="<?php echo $product['stock_quantity']; ?>">
                    </div>

                    <div class="form-group full-width">
                        <label>Product Image</label>
                        
                        <?php if(!empty($product['image_url'])): ?>
                            <div class="current-image">
                                <img src="../uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="Current Product Image">
                                <p>Current image (upload a new one to replace)</p>
                            </div>
                        <?php endif; ?>

                        <div class="image-upload" onclick="document.getElementById('image').click()">
                            <div class="upload-icon">📷</div>
                            <div class="upload-text">
                                <strong>Click to upload new image</strong> or drag and drop<br>
                                <small>PNG, JPG, GIF or WEBP (Max 5MB)</small>
                            </div>
                            <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(event)">
                        </div>
                        <div class="image-preview" id="imagePreview">
                            <img id="preview" src="" alt="Preview">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>