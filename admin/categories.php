<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once 'includes/admin_auth.php';

$success = '';
$error = '';

// Handle delete action
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $category_id = intval($_GET['delete']);
    
    // Check if category has products
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $product_count = $check_stmt->get_result()->fetch_assoc()['count'];
    
    if($product_count > 0) {
        $error = "Cannot delete category! It has $product_count product(s) assigned to it.";
    } else {
        // Get category image to delete
        $img_query = $conn->prepare("SELECT image_url FROM categories WHERE category_id = ?");
        $img_query->bind_param("i", $category_id);
        $img_query->execute();
        $img_result = $img_query->get_result();
        
        if($img_result->num_rows > 0) {
            $category = $img_result->fetch_assoc();
            
            // Delete image file if exists
            if(!empty($category['image_url']) && file_exists("../uploads/categories/" . $category['image_url'])) {
                unlink("../uploads/categories/" . $category['image_url']);
            }
            
            // Delete category
            $delete_stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
            $delete_stmt->bind_param("i", $category_id);
            
            if($delete_stmt->execute()) {
                $success = "Category deleted successfully!";
            } else {
                $error = "Error deleting category!";
            }
        }
    }
}

// Handle edit category
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['category_id'])) {
    $category_id = intval($_POST['category_id']);
    $category_name = trim($_POST['category_name']);
    $category_type = trim($_POST['category_type']);
    
    // Validate category name
    if(empty($category_name)) {
        $error = "Category name is required!";
    } elseif(strlen($category_name) < 2) {
        $error = "Category name must be at least 2 characters long!";
    } elseif(strlen($category_name) > 100) {
        $error = "Category name must not exceed 100 characters!";
    } elseif(!preg_match("/^[a-zA-Z0-9\s\-&'.]+$/", $category_name)) {
        $error = "Category name can only contain letters, numbers, spaces, hyphens, ampersands, and apostrophes!";
    } else {
        // Check for duplicate category name (excluding current category)
        $check_duplicate = $conn->prepare("SELECT category_id FROM categories WHERE category_name = ? AND category_id != ?");
        $check_duplicate->bind_param("si", $category_name, $category_id);
        $check_duplicate->execute();
        $duplicate_result = $check_duplicate->get_result();
        
        if($duplicate_result->num_rows > 0) {
            $error = "A category with this name already exists!";
        }
    }
    
    if(empty($error)) {
        $image_url = '';
        
        // Handle image upload
        if(isset($_FILES['image_url']) && $_FILES['image_url']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['image_url']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if(!in_array($file_ext, $allowed)) {
                $error = "Only JPG, PNG, GIF, and WEBP images are allowed!";
            } elseif($_FILES['image_url']['size'] > 5000000) { // 5MB limit
                $error = "Image size must not exceed 5MB!";
            } else {
                $image_url = uniqid() . '_' . time() . '.' . $file_ext;
                $upload_path = '../uploads/categories/';
                
                if(!file_exists($upload_path)) {
                    mkdir($upload_path, 0777, true);
                }
                
                if(!move_uploaded_file($_FILES['image_url']['tmp_name'], $upload_path . $image_url)) {
                    $error = "Failed to upload image!";
                    $image_url = '';
                }
            }
        }
        
        if(empty($error)) {
            // Update existing category
            if(!empty($image_url)) {
                // Delete old image
                $old_img = $conn->query("SELECT image_url FROM categories WHERE category_id = $category_id")->fetch_assoc();
                if(!empty($old_img['image_url']) && file_exists('../uploads/categories/' . $old_img['image_url'])) {
                    unlink('../uploads/categories/' . $old_img['image_url']);
                }
                
                $stmt = $conn->prepare("UPDATE categories SET category_name = ?, category_type = ?, image_url = ? WHERE category_id = ?");
                $stmt->bind_param("sssi", $category_name, $category_type, $image_url, $category_id);
            } else {
                $stmt = $conn->prepare("UPDATE categories SET category_name = ?, category_type = ? WHERE category_id = ?");
                $stmt->bind_param("ssi", $category_name, $category_type, $category_id);
            }
            
            if($stmt->execute()) {
                $success = "Category updated successfully!";
                header("Location: categories.php");
                exit();
            } else {
                $error = "Error updating category!";
            }
        }
    }
}

// sab category with count
$categories = $conn->query("SELECT c.*, 
                           CASE 
                               WHEN c.category_type = 'room' THEN (SELECT COUNT(*) FROM products WHERE category_id = c.category_id)
                               WHEN c.category_type = 'style' THEN (SELECT COUNT(*) FROM products WHERE style_id = c.category_id)
                               ELSE 0
                           END as product_count
                           FROM categories c 
                           ORDER BY c.category_type ASC, c.category_name ASC");
// Get category for editing
$edit_category = null;
if(isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_category = $edit_stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management - DecorHub Admin</title>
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

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .content-single {
            display: block;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
            transition: border 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1e3c72;
        }

        .form-group input.error {
            border-color: #dc3545;
        }

        .error-message {
            color: #dc3545;
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }

        .error-message.show {
            display: block;
        }


        .image-upload {
            border: 2px dashed #e5e7eb;
            border-radius: 8px;
            padding: 20px;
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
            font-size: 36px;
            margin-bottom: 10px;
            color: #999;
        }

        .upload-text {
            color: #666;
            font-size: 13px;
        }

        .current-image {
            margin-bottom: 15px;
            text-align: center;
        }

        .current-image img {
            max-width: 150px;
            max-height: 150px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            width: 100%;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-secondary:hover {
            background: #5a6268;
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

        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .category-list {
            display: grid;
            gap: 15px;
        }

        .category-item {
            display: grid;
            grid-template-columns: 80px 1fr auto;
            gap: 15px;
            align-items: center;
            padding: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .category-item:hover {
            background: #f8f9fa;
            border-color: #1e3c72;
        }

        .category-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            background: #f0f0f0;
        }

        .category-info h4 {
            color: #333;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .category-info p {
            color: #666;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .category-badge {
            display: inline-block;
            padding: 3px 10px;
            background: #e3f2fd;
            color: #1976d2;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .category-actions {
            display: flex;
            gap: 8px;
        }

        .no-categories {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-categories-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .category-item {
                grid-template-columns: 60px 1fr;
                gap: 10px;
            }

            .category-img {
                width: 60px;
                height: 60px;
            }

            .category-actions {
                grid-column: 1 / -1;
                justify-content: flex-end;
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
                <a href="categories.php" class="active">Categories</a>
                <a href="orders.php">Orders</a>
                <a href="customers.php">Customers</a>
                <a href="../includes/logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h2>Categories Management</h2>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="<?php echo $edit_category ? 'content-grid' : 'content-single'; ?>">
            <?php if($edit_category): ?>
                <!-- Edit Category Form -->
                <div class="card">
                    <h3>Edit Category</h3>
                    
                    <form method="POST" action="" enctype="multipart/form-data" id="editCategoryForm">
                        <input type="hidden" name="category_id" value="<?php echo $edit_category['category_id']; ?>">

                        <div class="form-group">
                            <label for="category_name">Category Name *</label>
                            <input type="text" 
                                   id="category_name" 
                                   name="category_name" 
                                   required 
                                   minlength="2"
                                   maxlength="100"
                                   placeholder="e.g., Living Room" 
                                   value="<?php echo htmlspecialchars($edit_category['category_name']); ?>"
                                   onkeyup="validateCategoryName()">

                            <div class="error-message" id="nameError"></div>
                        </div>

                        <div class="form-group">
                            <label for="category_type">Category Type</label>
                            <select id="category_type" name="category_type" required>
                            <option value="room" <?php echo ($edit_category['category_type'] == 'room') ? 'selected' : ''; ?>>Room Category</option>
                            <option value="style" <?php echo ($edit_category['category_type'] == 'style') ? 'selected' : ''; ?>>Style Category</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Category Image</label>
                            
                            <?php if(!empty($edit_category['image_url'])): ?>
                                <div class="current-image">
                                    <img src="../uploads/categories/<?php echo htmlspecialchars($edit_category['image_url']); ?>" alt="Current Image">
                                    <p style="margin-top: 8px; font-size: 13px; color: #666;">Current image</p>
                                </div>
                            <?php endif; ?>

                            <div class="image-upload" onclick="document.getElementById('image_url').click()">
                                <div class="upload-icon">📷</div>
                                <div class="upload-text">
                                    <strong>Click to upload new image</strong><br>
                                    <small>PNG, JPG, GIF or WEBP (Max 5MB)</small>
                                </div>
                                <input type="file" id="image_url" name="image_url" accept="image/*" onchange="validateImage()">
                            </div>
                            <div class="error-message" id="imageError"></div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="submitBtn">Update Category</button>
                        <a href="categories.php" class="btn btn-secondary" style="width: 100%; margin-top: 10px; text-align: center;">Cancel Edit</a>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Categories List -->
            <div class="card">
                <h3>All Categories (<?php echo $categories->num_rows; ?>)</h3>

                <?php if($categories->num_rows > 0): ?>
                    <div class="category-list">
                        <?php while($cat = $categories->fetch_assoc()): ?>
                            <div class="category-item">
                                <div>
                                    <?php if(!empty($cat['image_url'])): ?>
                                        <img src="../uploads/categories/<?php echo htmlspecialchars($cat['image_url']); ?>" alt="Category" class="category-img">
                                    <?php else: ?>
                                        <div class="category-img" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 32px;">📁</div>
                                    <?php endif; ?>
                                </div>

                                <div class="category-info">
                                    <h4><?php echo htmlspecialchars($cat['category_name']); ?></h4>
                                    <?php if(!empty($cat['category_type'])): ?>
                                        <p><strong>Type:</strong> <?php echo htmlspecialchars($cat['category_type']); ?></p>
                                    <?php endif; ?>
                                    <p>
                                        <span class="category-badge">
                                            <?php echo $cat['product_count']; ?> Product<?php echo $cat['product_count'] != 1 ? 's' : ''; ?>
                                        </span>
                                    </p>
                                </div>

                                <div class="category-actions">
                                    <a href="?edit=<?php echo $cat['category_id']; ?>" class="btn btn-edit">Edit</a>
                                    <a href="?delete=<?php echo $cat['category_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this category?')">Delete</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-categories">
                        <div class="no-categories-icon">📁</div>
                        <h3>No Categories Available</h3>
                        <p>There are currently no categories in the system.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function validateCategoryName() {
            const input = document.getElementById('category_name');
            const errorDiv = document.getElementById('nameError');
            const submitBtn = document.getElementById('submitBtn');
            const value = input.value.trim();
            const length = value.length;
            
            
            let isValid = true;
            let errorMessage = '';
            
            if (length === 0) {
                errorMessage = 'Category name is required';
                isValid = false;
            } else if (length < 2) {
                errorMessage = 'Category name must be at least 2 characters';
                isValid = false;
            } else if (length > 100) {
                errorMessage = 'Category name must not exceed 100 characters';
                isValid = false;
            } else if (!/^[a-zA-Z0-9\s\-&'.]+$/.test(value)) {
                errorMessage = 'Category name can only contain letters, numbers, spaces, hyphens, ampersands, and apostrophes';
                isValid = false;
            }
            
            if (!isValid) {
                input.classList.add('error');
                errorDiv.textContent = errorMessage;
                errorDiv.classList.add('show');
                submitBtn.disabled = true;
            } else {
                input.classList.remove('error');
                errorDiv.classList.remove('show');
                submitBtn.disabled = false;
            }
            
            return isValid;
        }
        
        function validateImage() {
            const input = document.getElementById('image_url');
            const errorDiv = document.getElementById('imageError');
            const file = input.files[0];
            
            if (!file) return true;
            
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            const maxSize = 5 * 1024 * 1024; // 5MB
            
            let isValid = true;
            let errorMessage = '';
            
            if (!allowedTypes.includes(file.type)) {
                errorMessage = 'Only JPG, PNG, GIF, and WEBP images are allowed';
                isValid = false;
            } else if (file.size > maxSize) {
                errorMessage = 'Image size must not exceed 5MB';
                isValid = false;
            }
            
            if (!isValid) {
                input.value = '';
                errorDiv.textContent = errorMessage;
                errorDiv.classList.add('show');
            } else {
                errorDiv.classList.remove('show');
            }
            
            return isValid;
        }
        
        // Form submission validation
        document.getElementById('editCategoryForm')?.addEventListener('submit', function(e) {
            const isNameValid = validateCategoryName();
            const isImageValid = validateImage();
            
            if (!isNameValid || !isImageValid) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
        
        // Real-time validation as user types
        document.getElementById('category_name')?.addEventListener('input', validateCategoryName);
    </script>
</body>
</html>