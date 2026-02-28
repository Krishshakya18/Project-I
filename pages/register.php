<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - DecorHub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #c9b896;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .container {
            display: flex;
            width: 100%;
            max-width: 1400px;
            background: #f5f0e8;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            min-height: 700px;
        }

        .left-section {
            flex: 1;
            padding: 60px 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .register-header h1 {
            font-size: 42px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 12px;
        }

        .register-header p {
            color: #8b9dc3;
            font-size: 16px;
            margin-bottom: 40px;
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            color: #4a5568;
            font-size: 15px;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .required {
            color: #e53e3e;
        }

        .password-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid transparent;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .password-wrapper input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #8b9dc3;
            transition: color 0.3s ease;
            user-select: none;
        }

        .toggle-password:hover {
            color: #7c3aed;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
            display: block;
        }

        .form-group input:focus {
            outline: none;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.15);
            border-color: #7c3aed;
        }

        .form-group input.error {
            border-color: #e53e3e;
        }

        .form-group input::placeholder {
            color: #cbd5e0;
        }

        .form-group small {
            display: block;
            margin-top: 8px;
            color: #8b9dc3;
            font-size: 13px;
        }

        .error-message {
            color: #e53e3e;
            font-size: 13px;
            margin-top: 8px;
            display: none;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .btn-register {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 58, 237, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .form-footer {
            text-align: center;
            margin-top: 35px;
            color: #8b9dc3;
            font-size: 15px;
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
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .alert-danger {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .right-section {
            flex: 1;
            background: #e8e0d5;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            margin: 20px;
        }

        .decorative-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            border-radius: 20px;
        }

        @media (max-width: 1200px) {
            .left-section {
                padding: 50px 60px;
            }
        }

        @media (max-width: 968px) {
            body {
                padding: 20px;
            }

            .container {
                flex-direction: column;
                border-radius: 20px;
            }

            .right-section {
                min-height: 350px;
                order: -1;
                margin: 20px 20px 0 20px;
            }

            .left-section {
                padding: 40px 30px;
            }

            .register-header h1 {
                font-size: 36px;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }

        @media (max-width: 480px) {
            .left-section {
                padding: 30px 20px;
            }

            .register-header h1 {
                font-size: 32px;
            }

            .right-section {
                min-height: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="left-section">
            <div class="register-header">
                <h1>Create Account</h1>
                <p>Welcome! Please enter your details.</p>
            </div>

            <?php 
            if(isset($_SESSION['error'])) {
                echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>

            <form method="POST" action="register_process.php" id="registerForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name <span class="required">*</span></label>
                        <input type="text" id="first_name" name="first_name" 
                               required minlength="2" maxlength="50"
                               pattern="[A-Za-z\s]+"
                               title="First name should contain only letters"
                               placeholder="Enter your first name">
                        <span class="error-message" id="first_name_error">Please enter a valid first name (letters only, 2-50 characters)</span>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" 
                               required minlength="2" maxlength="50"
                               pattern="[A-Za-z\s]+"
                               title="Last name should contain only letters"
                               placeholder="Enter your last name">
                        <span class="error-message" id="last_name_error">Please enter a valid last name (letters only, 2-50 characters)</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" 
                           required maxlength="100"
                           title="Enter valid email address"
                           placeholder="Enter your email">
                    <span class="error-message" id="email_error">Please enter a valid email address</span>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" 
                           required
                           pattern="(\+977[-\s]?)?[9][0-9]{9}"
                           title="Enter valid Nepal phone number"
                           placeholder="98XXXXXXXX or +977-98XXXXXXXX">
                    <span class="error-message" id="phone_error">Please enter a valid 10-digit Nepal phone number</span>
                </div>

                <div class="form-group">
                    <label for="address">Address <span class="required">*</span></label>
                    <input type="text" id="address" name="address" 
                           required minlength="5" maxlength="200"
                           title="Enter your complete address"
                           placeholder="Enter your address">
                    <span class="error-message" id="address_error">Please enter your complete address (min 5 characters)</span>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" 
                               required minlength="8" maxlength="100"
                               title="Password must be 8-100 characters with uppercase, lowercase, and special character"
                               placeholder="••••••••">
                        <span class="toggle-password" onclick="togglePassword('password')">
                            <svg id="eye-password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="eye-slash-password" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </span>
                    </div>
                    <small>Must be 8-100 characters with uppercase, lowercase, and special character</small>
                    <span class="error-message" id="password_error">Password must be 8-100 characters</span>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" 
                               required minlength="8" maxlength="100"
                               title="Please confirm your password"
                               placeholder="••••••••">
                        <span class="toggle-password" onclick="togglePassword('confirm_password')">
                            <svg id="eye-confirm_password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="eye-slash-confirm_password" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </span>
                    </div>
                    <span class="error-message" id="confirm_password_error">Passwords do not match</span>
                </div>

                <button type="submit" class="btn-register" id="submitBtn">Sign up</button>
            </form>

            <div class="form-footer">
                <p>Already have an account? <a href="login.php">Sign in</a></p>
            </div>
        </div>

        <div class="right-section">
            <img src="image.png" alt="Decorative home decor interior" class="decorative-image">
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const eyeIcon = document.getElementById('eye-' + fieldId);
            const eyeSlashIcon = document.getElementById('eye-slash-' + fieldId);
            
            if (field.type === 'password') {
                field.type = 'text';
                eyeIcon.style.display = 'none';
                eyeSlashIcon.style.display = 'block';
            } else {
                field.type = 'password';
                eyeIcon.style.display = 'block';
                eyeSlashIcon.style.display = 'none';
            }
        }

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            
            // Validate first name
            const firstName = document.getElementById('first_name');
            const firstNameError = document.getElementById('first_name_error');
            const namePattern = /^[A-Za-z\s]{2,50}$/;
            
            if (!firstName.value.trim()) {
                firstNameError.textContent = 'First name is required';
                firstNameError.style.display = 'block';
                firstName.classList.add('error');
                isValid = false;
            } else if (!namePattern.test(firstName.value.trim())) {
                firstNameError.textContent = 'First name should contain only letters (2-50 characters)';
                firstNameError.style.display = 'block';
                firstName.classList.add('error');
                isValid = false;
            } else {
                firstNameError.style.display = 'none';
                firstName.classList.remove('error');
            }
            
            // Validate last name
            const lastName = document.getElementById('last_name');
            const lastNameError = document.getElementById('last_name_error');
            
            if (!lastName.value.trim()) {
                lastNameError.textContent = 'Last name is required';
                lastNameError.style.display = 'block';
                lastName.classList.add('error');
                isValid = false;
            } else if (!namePattern.test(lastName.value.trim())) {
                lastNameError.textContent = 'Last name should contain only letters (2-50 characters)';
                lastNameError.style.display = 'block';
                lastName.classList.add('error');
                isValid = false;
            } else {
                lastNameError.style.display = 'none';
                lastName.classList.remove('error');
            }
            
            // Validate email
            const email = document.getElementById('email');
            const emailError = document.getElementById('email_error');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!email.value.trim()) {
                emailError.textContent = 'Email address is required';
                emailError.style.display = 'block';
                email.classList.add('error');
                isValid = false;
            } else if (!emailPattern.test(email.value)) {
                emailError.textContent = 'Please enter a valid email address';
                emailError.style.display = 'block';
                email.classList.add('error');
                isValid = false;
            } else if (email.value.length > 100) {
                emailError.textContent = 'Email must be less than 100 characters';
                emailError.style.display = 'block';
                email.classList.add('error');
                isValid = false;
            } else {
                emailError.style.display = 'none';
                email.classList.remove('error');
            }
            
            // Validate phone (now required)
            const phone = document.getElementById('phone');
            const phoneError = document.getElementById('phone_error');
            const phonePattern = /^(\+977[-\s]?)?[9][0-9]{9}$/;
            
            if (!phone.value.trim()) {
                phoneError.textContent = 'Phone number is required';
                phoneError.style.display = 'block';
                phone.classList.add('error');
                isValid = false;
            } else if (!phonePattern.test(phone.value.replace(/[\s\-]/g, ''))) {
                phoneError.textContent = 'Please enter a valid 10-digit Nepal phone number starting with 9';
                phoneError.style.display = 'block';
                phone.classList.add('error');
                isValid = false;
            } else {
                phoneError.style.display = 'none';
                phone.classList.remove('error');
            }
            
            // Validate address
            const address = document.getElementById('address');
            const addressError = document.getElementById('address_error');
            
            if (!address.value.trim()) {
                addressError.textContent = 'Address is required';
                addressError.style.display = 'block';
                address.classList.add('error');
                isValid = false;
            } else if (address.value.trim().length < 5) {
                addressError.textContent = 'Address must be at least 5 characters';
                addressError.style.display = 'block';
                address.classList.add('error');
                isValid = false;
            } else if (address.value.length > 200) {
                addressError.textContent = 'Address must be less than 200 characters';
                addressError.style.display = 'block';
                address.classList.add('error');
                isValid = false;
            } else {
                addressError.style.display = 'none';
                address.classList.remove('error');
            }
            
            // Validate password
            const password = document.getElementById('password');
            const passwordError = document.getElementById('password_error');
            
            if (!password.value) {
                passwordError.textContent = 'Password is required';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else if (password.value.length < 8) {
                passwordError.textContent = 'Password must be at least 8 characters';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else if (password.value.length > 100) {
                passwordError.textContent = 'Password must be less than 100 characters';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else if (!/[A-Z]/.test(password.value)) {
                passwordError.textContent = 'Password must contain at least one uppercase letter';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else if (!/[a-z]/.test(password.value)) {
                passwordError.textContent = 'Password must contain at least one lowercase letter';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password.value)) {
                passwordError.textContent = 'Password must contain at least one special character';
                passwordError.style.display = 'block';
                password.classList.add('error');
                isValid = false;
            } else {
                passwordError.style.display = 'none';
                password.classList.remove('error');
            }
            
            // Validate confirm password
            const confirmPassword = document.getElementById('confirm_password');
            const confirmPasswordError = document.getElementById('confirm_password_error');
            
            if (!confirmPassword.value) {
                confirmPasswordError.textContent = 'Please confirm your password';
                confirmPasswordError.style.display = 'block';
                confirmPassword.classList.add('error');
                isValid = false;
            } else if (password.value !== confirmPassword.value) {
                confirmPasswordError.textContent = 'Passwords do not match';
                confirmPasswordError.style.display = 'block';
                confirmPassword.classList.add('error');
                isValid = false;
            } else {
                confirmPasswordError.style.display = 'none';
                confirmPassword.classList.remove('error');
            }
            
            if (!isValid) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            
            // Disable submit button to prevent double submission
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating Account...';
            
            // Submit form
            this.submit();
        });

        // Clear error on input
        document.querySelectorAll('input').forEach(field => {
            field.addEventListener('input', function() {
                const error = document.getElementById(this.id + '_error');
                if (error) {
                    error.style.display = 'none';
                    this.classList.remove('error');
                }
            });
        });
    </script>
</body>
</html>