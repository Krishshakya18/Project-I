<?php
// Site Configuration
define('SITE_NAME', 'DecorHub');
define('SITE_URL', 'http://localhost:8888/decorhub/');

// File paths for Mac (MAMP)
define('BASE_PATH', '/Applications/MAMP/htdocs/decorhub/');
define('UPLOAD_PATH', BASE_PATH . 'uploads/');
define('ASSETS_PATH', BASE_PATH . 'assets/');

// Upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Pagination
define('PRODUCTS_PER_PAGE', 12);

// Tax rate (13% for Nepal)
define('TAX_RATE', 0.13);

// Currency
define('CURRENCY', 'Rs. ');
?>