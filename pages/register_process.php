<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';

// user pahilai log in bhaye product dekhaucha
if(isset($_SESSION['user_id'])) {
    header("Location: products.php");
    exit();
}

// Form Submision herxa
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $_SESSION['error'] = "All required fields must be filled!";
        header("Location: register.php");
        exit();
    }
    
    // First name validate
    if(!preg_match("/^[a-zA-Z ]+$/", $first_name)) {
        $_SESSION['error'] = "First name can only contain letters and spaces!";
        header("Location: register.php");
        exit();
    }
    
    // Second name validate
    if(!preg_match("/^[a-zA-Z ]+$/", $last_name)) {
        $_SESSION['error'] = "Last name can only contain letters and spaces!";
        header("Location: register.php");
        exit();
    }
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format!";
        header("Location: register.php");
        exit();
    }
    
    // Validate Nepal phone number (compulsory field)
    if(empty($phone)) {
        $_SESSION['error'] = "Phone number is required!";
        header("Location: register.php");
        exit();
    }
    
    // Remove spaces, hyphens, and other formatting characters
    $cleaned_phone = preg_replace('/[\s\-]/', '', $phone);
    
    // Accept: 98XXXXXXXX (10 digits) or +97798XXXXXXXX (with country code)
    if(!preg_match("/^(\+977)?[9][0-9]{9}$/", $cleaned_phone)) {
        $_SESSION['error'] = "Invalid Nepal phone number! Use format: 98XXXXXXXX or +977-98XXXXXXXX";
        header("Location: register.php");
        exit();
    }
    
    // Normalize phone number to include +977 for storage
    if(substr($cleaned_phone, 0, 4) !== '+977') {
        $phone = '+977' . $cleaned_phone;
    } else {
        $phone = $cleaned_phone;
    }
    
    if(empty($address)){
        $_SESSION['error'] = "Address is required";
        header("Location: register.php");
        exit();
    }
    if(!preg_match("/^[a-zA-Z0-9\s]+$/",$address)){
        $_SESSION['error'] = "Address can only contain letters, numbers, and spaces!";
        header("Location: register.php");
        exit();
    }
    
    // password ko length min 8 herxa
    if(strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters long!";
        header("Location: register.php");
        exit();
    }
    
    // Upper case cha ki chaina herxa
    if(!preg_match("/[A-Z]/", $password)) {
        $_SESSION['error'] = "Password must contain at least one uppercase letter!";
        header("Location: register.php");
        exit();
    }
    
    // Lowercase cha ki chana herxa
    if(!preg_match("/[a-z]/", $password)) {
        $_SESSION['error'] = "Password must contain at least one lowercase letter!";
        header("Location: register.php");
        exit();
    }
    
    // Special character cha ki chaina herxa
    if(!preg_match("/[!@#$%^&*()_+\-=\[\]{};':\"\\|,.<>\/?]/", $password)) {
        $_SESSION['error'] = "Password must contain at least one special character (!@#$%^&* etc.)";
        header("Location: register.php");
        exit();
    }
    
    if($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match!";
        header("Location: register.php");
        exit();
    }
    
    // Check if email already exists
    $check_email = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $result = $check_email->get_result();
    
    if($result->num_rows > 0) {
        $_SESSION['error'] = "Email already registered!";
        header("Location: register.php");
        exit();
    }
    
    // Hash ma password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    //user lai insert
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, address, password) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $address, $hashed_password);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Registration successful! You can now login.";
        if(isset($_GET['redirect'])) {
            header("Location: register_success.html?redirect=" . urlencode($_GET['redirect']));
        } else {
            header("Location: register_success.html");
        }
        exit();
    } else {
        $_SESSION['error'] = "Registration failed. Please try again.";
        header("Location: register.php");
        exit();
    }
} else {
    header("Location: register.php");
    exit();
}
?>