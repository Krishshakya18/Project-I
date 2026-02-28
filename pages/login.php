<?php 
session_start();
require_once '../config/database.php';
require_once '../config/config.php';

$error = '';

// Get redirect parameter
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// If user is already logged in, redirect
if(isset($_SESSION['user_id'])) {
    if(!empty($redirect)) {
        header("Location: " . $redirect);
    } else {
        header("Location: products.php");
    }
    exit();
}

if(isset($_SESSION['admin_id'])) {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if(empty($email) || empty($password)) {
        $error = "Email and password are required!";
    } else {
        // First, check if it's an admin
        $admin_stmt = $conn->prepare("SELECT admin_id, username, email, password FROM admin WHERE email = ? OR username = ?");
        $admin_stmt->bind_param("ss", $email, $email);
        $admin_stmt->execute();
        $admin_result = $admin_stmt->get_result();
        
        if($admin_result->num_rows == 1) {
            // It's an admin
            $admin = $admin_result->fetch_assoc();
            
            if(password_verify($password, $admin['password'])) {
                // Set admin session
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                
                // Update last login
                $update = $conn->prepare("UPDATE admin SET last_login = NOW() WHERE admin_id = ?");
                $update->bind_param("i", $admin['admin_id']);
                $update->execute();
                
                header("Location: ../admin/dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            // Check if it's a regular user
            $user_stmt = $conn->prepare("SELECT user_id, first_name, last_name, email, password FROM users WHERE email = ?");
            $user_stmt->bind_param("s", $email);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            
            if($user_result->num_rows == 1) {
                $user = $user_result->fetch_assoc();
                
                if(password_verify($password, $user['password'])) {
                    // Set user session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    // Redirect to original page or products page
                    if(!empty($redirect)) {
                        header("Location: " . $redirect);
                    } else {
                        header("Location: products.php");
                    }
                    exit();
                } else {
                    $error = "Invalid email or password!";
                }
            } else {
                $error = "Invalid email or password!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DecorHub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Arial', sans-serif;
            background: #dfc191ff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 1200px;
            min-height: 600px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
            background: linear-gradient(135deg, #ebd2a1ff 0%, #ffffffff 100%);
        }

        .login-left {
            flex: 1;
            padding: 80px 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right {
            flex: 1;
            background: #fafafa;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .decorative-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        .login-header h1 {
            color: #1a1a1a;
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #9ca3af;
            font-size: 15px;
            margin-bottom: 40px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            color: #374151;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #000000ff;
    text-decoration: none;
    font-size: 20px;
    font-weight: 500;
    margin-bottom: 24px;
    transition: all 0.3s ease;
    padding: 8px 12px;
    border-radius: 8px;
    margin-left: -12px;
}

.back-link:hover {
    background: rgba(124, 58, 237, 0.1);
    color: white;
    transform: translateX(-2px);
}

.back-link svg {
    width: 18px;
    height: 18px;
    transition: transform 0.3s ease;
}

.back-link:hover svg {
    transform: translateX(-3px);
}
        .password-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .password-input-wrapper input {
            padding-right: 45px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #7c3aed;
            background: white;
        }

        .form-group input::placeholder {
            color: #d1d5db;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            transition: color 0.3s ease;
        }

        .toggle-password:hover {
            color: #7c3aed;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: #7c3aed;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 16px;
        }

        .btn-login:hover {
            background: #6d28d9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .form-footer {
            text-align: center;
            margin-top: 32px;
        }

        .form-footer p {
            color: #9ca3af;
            font-size: 14px;
        }

        .form-footer a {
            color: #7c3aed;
            text-decoration: none;
            font-weight: 600;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 14px;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        @media (max-width: 968px) {
            .login-wrapper {
                flex-direction: column;
            }

            .login-right {
                min-height: 300px;
                order: -1;
            }

            .login-left {
                padding: 40px 30px;
            }
        }

        @media (max-width: 480px) {
            .login-left {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-left">
            <div class="login-header">
<a href="products.php" class="back-link">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
    </svg>
    Back to Products
</a>
                <h1>Welcome </h1>
                <p>Welcome! Please enter your details.</p>
            </div>

            <?php 
            if($error) {
                echo '<div class="alert alert-danger">' . htmlspecialchars($error) . '</div>';
            }
            ?>

            <form method="POST" action="<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : ''; ?>">
                <div class="form-group">
                    <label for="email">Email / Username</label>
                    <input type="text" id="email" name="email" required placeholder="Enter your email or username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-wrapper">
                        <input type="password" id="password" name="password" required placeholder="•••••••">
                        <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                            <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="eye-off-icon" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Sign in</button>
            </form>

            <div class="form-footer">
                <p>Don't have an account? <a href="register.php<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : ''; ?>">Sign up</a></p>
            </div>
        </div>

        <div class="login-right">
            <img src="backimg.png" alt="Decorative home decor store" class="decorative-image">
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            const eyeOffIcon = document.getElementById('eye-off-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.style.display = 'none';
                eyeOffIcon.style.display = 'block';
            } else {
                passwordInput.type = 'password';
                eyeIcon.style.display = 'block';
                eyeOffIcon.style.display = 'none';
            }
        }
    </script>kf
</body>
</html>