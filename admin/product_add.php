<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

$error = '';
$success = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $style_id = !empty($_POST['style_id']) && intval($_POST['style_id'] > 0) ? intval($_POST['style_id']) : NULL; 
    $stock_quantity = intval($_POST['stock_quantity']);

    // Product name validation
    if(empty($name)){
        $error = "Product name is required!";
    } elseif(strlen($name) < 3){
        $error = "Product name must contain at least 3 characters!";
    } elseif(strlen($name) > 100) {
        $error = "Product name cannot exceed 100 characters!";
    } elseif(!preg_match("/^[a-zA-Z0-9\s()\-]+$/", $name)){
        $error = "Product name contains invalid characters!";
    }
    
    // Check for duplicate product name
    if(empty($error)){
        $check_stmt = $conn->prepare("SELECT product_id FROM products WHERE product_name = ?");
        $check_stmt->bind_param("s", $name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if($check_result->num_rows > 0) {
            $error = "A product with this name already exists!";
        }
        $check_stmt->close();
    }

    // Price validation
    if(empty($error) && $price < 10){
        $error = "Price must be at least Rs. 10!";
    } elseif(empty($error) && $price > 1000000){
        $error = "Price cannot exceed Rs. 1,000,000!";
    }
    
    // Stock validation
    if(empty($error) && $stock_quantity < 0){
        $error = "Stock quantity cannot be negative!";
    } elseif(empty($error) && $stock_quantity > 10000){
        $error = "Stock quantity cannot exceed 10,000 units!";
    }
    
    // Category validation
    if(empty($error) && $category_id <= 0) {
        $error = "Please select a room category!";
    }
    
    // Image upload handling with proper validation
    $image_name = '';
    
    if(empty($error) && isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $file_size = $_FILES['image']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB in bytes
        
        // Validate file extension
        if(!in_array($file_ext, $allowed)) {
            $error = "Only JPG, PNG, GIF, and WEBP images are allowed!";
        } 
        // Validate file size
        elseif($file_size > $max_size) {
            $error = "Image size cannot exceed 5MB!";
        } 
        else {
            // Create unique filename
            $image_name = uniqid() . '_' . time() . '.' . $file_ext;
            $upload_path = '../uploads/products/';
            
            // Create directory if it doesn't exist
            if(!file_exists($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            
            // Move uploaded file
            if(!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path . $image_name)) {
                $error = "Failed to upload image!";
                $image_name = '';
            }
        }
    } elseif(empty($error) && isset($_FILES['image']) && $_FILES['image']['error'] != 4) {
        // Handle other upload errors (error code 4 means no file was uploaded)
        switch($_FILES['image']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $error = "Image file is too large!";
                break;
            case UPLOAD_ERR_PARTIAL:
                $error = "Image was only partially uploaded!";
                break;
            default:
                $error = "Error uploading image!";
                break;
        }
    }
    
    // Insert product if no errors
    if(empty($error)) {
        $stmt = $conn->prepare("INSERT INTO products (product_name, price, category_id, style_id, stock_quantity, image_url, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sdiiss", $name, $price, $category_id, $style_id, $stock_quantity, $image_name);
        
        if($stmt->execute()) {
            $success = "Product added successfully!";
           
            $_POST = array();
            $name = '';
            $price = $stock_quantity = 0;
            $category_id = $style_id = 0;
        } else {
            $error = "Error adding product: " . $conn->error;
            
            // Delete uploaded image if database insert fails
            if(!empty($image_name) && file_exists('../uploads/products/' . $image_name)) {
                unlink('../uploads/products/' . $image_name);
            }
        }
        
        if(isset($stmt)) {
            $stmt->close();
        }
    } else {
       
        if(!empty($image_name) && file_exists('../uploads/products/' . $image_name)) {
            unlink('../uploads/products/' . $image_name);
        }
    }
}

// Get room categories (category_type = 'room')
$room_categories = [];
$room_result = $conn->query("SELECT category_id, category_name FROM categories WHERE category_type = 'room' ORDER BY category_name ASC");
if($room_result && $room_result->num_rows > 0) {
    while($row = $room_result->fetch_assoc()) {
        $room_categories[] = $row;
    }
}

// Get style categories (category_type = 'style')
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
    <title>Add Product - DecorHub Admin</title>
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
            color: white;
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
        .form-group select {
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
            transition: border 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #ebb47aff;
        }

        .form-group small {
            color: #666;
            margin-top: 5px;
            font-size: 12px;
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
            border-color: #ebb47aff;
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

        .upload-text strong {
            color: #333;
        }

        .image-error {
            color: #dc3545;
            font-size:  13px;
            margin-top: 10px;
            display: none;
            font-weight: 500;
        }

        .image-error.show {
            display: block;
        }
        .image-upload.error{
            border-color: #dc3545;;
        }
        .image-preview {
            margin-top: 20px;
            display: none;
            text-align: center;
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
                <img src="../assets/images/Decor.png" alt="Decorhub logo" class="navbar-logo">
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
            <h2>Add New Product</h2>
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
                        <input type="text" id="name" name="name" required minlength="3" maxlength="100" pattern="[a-zA-Z0-9\s()\-]+" placeholder="Enter product name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        <small>3-100 characters, letters, numbers, spaces, (), and - allowed</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Room Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Room Category</option>
                            <?php if(!empty($room_categories)): ?>
                                <?php foreach($room_categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category_id']); ?>" 
                                            <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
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
                            <option value="0">Select Style (Optional)</option>
                            <?php if(!empty($style_categories)): ?>
                                <?php foreach($style_categories as $style): ?>
                                    <option value="<?php echo htmlspecialchars($style['category_id']); ?>" 
                                            <?php echo (isset($_POST['style_id']) && $_POST['style_id'] == $style['category_id']) ? 'selected' : ''; ?>>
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
                        <input type="number" id="price" name="price" step="0.01" min="10" max="1000000" required placeholder="0.00" value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>">
                        <small>Min: Rs 10 | Max: Rs 1,000,000</small>
                    </div>

                    <div class="form-group">
                        <label for="stock_quantity">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="stock_quantity" name="stock_quantity" min="0" max="10000" required placeholder="0" value="<?php echo isset($_POST['stock_quantity']) ? $_POST['stock_quantity'] : ''; ?>">
                        <small>Min: 0 | Max: 10,000 units</small>
                    </div>

                    <div class="form-group full-width">
                        <label>Product Image</label>
                        <div class="image-upload" onclick="document.getElementById('image').click()">
                            <div class="upload-icon">📷</div>
                            <div class="upload-text">
                                <strong>Click to upload image</strong><br>
                                <small>PNG, JPG, GIF or WEBP (Max 5MB)</small>
                            </div>
                            <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(event)">
                        </div>
                        <div class="image-error" id="imageError"></div>
                        <div class="image-preview" id="imagePreview">
                            <img id="preview" src="" alt="Preview">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            const imageUpload = document.querySelector('image-upload');
            const imageError = document.getElementById('imageError');
            const imagePreview = document.getElementById('imagePreview');

            imageError.classList.remove('show');
            imageError.textContent = '';
            imageuUpload.classList.remove('error');

            if (file) {
                // Validate file size (5MB max)
                const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                if (file.size > maxSize) {
                    imageError.textContent = 'Image size cannot exceed 5Mb!';
                    imageError.classList.add('show');
                    imageuUpload.classLis.add('error');
                    event.target.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }

                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    imageError.textContent = 'Only JPEG ,JPG ,PNG ,GIF AND WEBP are allowed!';
                    imageError.classList.add('show');
                    imageUpload.classList.add('error');
                    event.target.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }

                // Show preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>