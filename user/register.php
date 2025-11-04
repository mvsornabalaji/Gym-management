<?php
session_start();
require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            $pdo = getDBConnection();

            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? UNION SELECT id FROM admin_login WHERE email = ?");
            $stmt->execute([$email, $email]);
            
            if ($stmt->fetch()) {
                $error = 'Email address is already registered';
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, 'member')");
                $stmt->execute([$name, $email, $phone, $address, $hashed_password]);
                
                $success = 'Registration successful! You can now login with your credentials.';
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Gym Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #27ae60;
            --danger-color: #e74c3c;
            --white: #ffffff;
            --shadow-heavy: 0 20px 40px rgba(0, 0, 0, 0.15);
            --border-radius: 15px;
            --border-radius-small: 8px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--primary-gradient);
            margin: 0;
            padding: 20px;
        }

        .register-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-heavy);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border: 2px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .register-header h2 {
            margin: 0 0 10px 0;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .register-form {
            padding: 30px;
            background: var(--white);
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-control {
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius-small);
            padding: 12px 15px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
            outline: none;
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: var(--border-radius-small);
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .alert {
            border: none;
            border-radius: var(--border-radius-small);
            padding: 15px 20px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: var(--white);
        }

        .alert-success {
            background: linear-gradient(135deg, #51cf66 0%, #40c057 100%);
            color: var(--white);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .login-link a:hover {
            color: var(--secondary-color);
        }

        /* Enhanced Responsive Design */
        
        /* Large screens (desktops) */
        @media (min-width: 1200px) {
            .register-container {
                max-width: 550px;
            }
            
            .register-header h2 {
                font-size: 2rem;
            }
        }

        /* Medium screens (tablets) */
        @media (max-width: 992px) {
            body {
                padding: 15px;
            }
            
            .register-container {
                max-width: 90%;
            }
            
            .register-header {
                padding: 25px;
            }
            
            .register-form {
                padding: 25px;
            }
        }

        /* Small screens (tablets portrait) */
        @media (max-width: 768px) {
            body {
                padding: 10px;
                min-height: 100vh;
                display: block;
            }
            
            .register-container {
                max-width: 100%;
                margin: 10px auto;
                min-height: auto;
            }

            .register-header {
                padding: 20px 15px;
            }
            
            .register-header h2 {
                font-size: 1.6rem;
            }

            .register-form {
                padding: 20px 15px;
            }

            .form-control {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 14px 16px;
            }
            
            .btn-primary {
                padding: 14px 30px;
                font-size: 1rem;
            }
            
            .form-label {
                font-size: 0.9rem;
            }
        }

        /* Extra small screens (phones) */
        @media (max-width: 576px) {
            body {
                padding: 5px;
            }
            
            .register-container {
                margin: 5px auto;
                border-radius: 10px;
            }

            .register-header {
                padding: 15px 10px;
            }
            
            .register-header h2 {
                font-size: 1.4rem;
            }
            
            .register-header p {
                font-size: 0.9rem;
            }

            .register-form {
                padding: 15px 10px;
            }

            .form-control {
                padding: 12px 14px;
                font-size: 16px;
            }
            
            .btn-primary {
                padding: 12px 25px;
                font-size: 0.95rem;
            }
            
            .form-label {
                font-size: 0.85rem;
                margin-bottom: 6px;
            }
            
            .mb-3 {
                margin-bottom: 1rem !important;
            }
            
            .mb-4 {
                margin-bottom: 1.25rem !important;
            }
            
            .alert {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
        }

        /* Very small screens (small phones) */
        @media (max-width: 400px) {
            .register-header h2 {
                font-size: 1.2rem;
            }
            
            .register-header p {
                font-size: 0.8rem;
            }
            
            .form-control {
                padding: 10px 12px;
            }
            
            .btn-primary {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
            
            .form-label {
                font-size: 0.8rem;
            }
        }

        /* Landscape orientation for mobile devices */
        @media (max-height: 600px) and (orientation: landscape) {
            body {
                padding: 5px;
                display: block;
            }
            
            .register-container {
                margin: 5px auto;
                max-width: 600px;
            }
            
            .register-header {
                padding: 10px 15px;
            }
            
            .register-header h2 {
                font-size: 1.3rem;
                margin-bottom: 5px;
            }
            
            .register-header p {
                font-size: 0.8rem;
            }
            
            .register-form {
                padding: 15px;
            }
            
            .form-control {
                padding: 8px 12px;
            }
            
            .btn-primary {
                padding: 8px 20px;
            }
            
            .mb-3 {
                margin-bottom: 0.75rem !important;
            }
        }

        /* Touch-friendly improvements */
        @media (hover: none) and (pointer: coarse) {
            .form-control {
                min-height: 44px; /* Apple's recommended touch target size */
            }
            
            .btn-primary {
                min-height: 44px;
                padding: 12px 30px;
            }
            
            .login-link a {
                padding: 8px 12px;
                display: inline-block;
                margin: 4px;
            }
        }

        /* High DPI screens */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .register-container {
                border-width: 1px;
            }
            
            .form-control {
                border-width: 1px;
            }
        }

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            .register-container {
                background: rgba(44, 62, 80, 0.95);
                border-color: rgba(255, 255, 255, 0.1);
            }

            .register-form {
                background: #2c3e50;
            }

            .form-label {
                color: #ecf0f1;
            }

            .form-control {
                background: rgba(255, 255, 255, 0.1);
                border-color: rgba(255, 255, 255, 0.2);
                color: #ecf0f1;
            }

            .form-control::placeholder {
                color: rgba(255, 255, 255, 0.6);
            }

            .login-link p {
                color: rgba(255, 255, 255, 0.7);
            }
        }

        /* Reduced motion support */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Print styles */
        @media print {
            body {
                background: white !important;
            }
            
            .register-container {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
            }
            
            .register-header {
                background: #f8f9fa !important;
                color: #333 !important;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h2><i class="fas fa-user-plus me-2"></i>Create Account</h2>
            <p class="mb-0">Join FitLife Gym today!</p>
        </div>

        <div class="register-form">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <div class="mb-3">
                    <label for="name" class="form-label">
                        <i class="fas fa-user me-2"></i>Full Name *
                    </label>
                    <input type="text" class="form-control" id="name" name="name"
                        value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                        placeholder="Enter your full name" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope me-2"></i>Email Address *
                    </label>
                    <input type="email" class="form-control" id="email" name="email"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        placeholder="Enter your email address" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">
                        <i class="fas fa-phone me-2"></i>Phone Number
                    </label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                        value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                        placeholder="Enter your phone number">
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">
                        <i class="fas fa-map-marker-alt me-2"></i>Address
                    </label>
                    <textarea class="form-control" id="address" name="address" rows="3"
                        placeholder="Enter your address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Password *
                    </label>
                    <input type="password" class="form-control" id="password" name="password"
                        placeholder="Enter your password (min 6 characters)" required>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Confirm Password *
                    </label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                        placeholder="Confirm your password" required>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg" id="registerBtn">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </button>
                </div>
            </form>

            <div class="login-link">
                <p class="mb-2">Already have an account?</p>
                <a href="login.php">
                    <i class="fas fa-sign-in-alt me-1"></i>Sign In
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.getElementById('registerForm');
            const registerBtn = document.getElementById('registerBtn');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');

            // Responsive viewport height adjustment
            function adjustViewportHeight() {
                const vh = window.innerHeight * 0.01;
                document.documentElement.style.setProperty('--vh', `${vh}px`);
            }
            
            adjustViewportHeight();
            window.addEventListener('resize', adjustViewportHeight);
            window.addEventListener('orientationchange', function() {
                setTimeout(adjustViewportHeight, 100);
            });

            // Form submission with loading state
            registerForm.addEventListener('submit', function(e) {
                // Check password match
                if (passwordInput.value !== confirmPasswordInput.value) {
                    e.preventDefault();
                    showMobileAlert('Passwords do not match!');
                    return;
                }

                // Add loading state
                registerBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
                registerBtn.disabled = true;
            });

            // Mobile-friendly alert function
            function showMobileAlert(message) {
                if (window.innerWidth <= 768) {
                    // Create custom mobile alert
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-danger mobile-alert';
                    alertDiv.innerHTML = `<i class="fas fa-exclamation-circle me-2"></i>${message}`;
                    alertDiv.style.cssText = `
                        position: fixed;
                        top: 20px;
                        left: 10px;
                        right: 10px;
                        z-index: 9999;
                        animation: slideDown 0.3s ease-out;
                    `;
                    
                    document.body.appendChild(alertDiv);
                    
                    setTimeout(() => {
                        alertDiv.remove();
                    }, 3000);
                } else {
                    alert(message);
                }
            }

            // Password confirmation validation
            confirmPasswordInput.addEventListener('input', function() {
                if (this.value && passwordInput.value) {
                    if (this.value === passwordInput.value) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    } else {
                        this.classList.remove('is-valid');
                        this.classList.add('is-invalid');
                    }
                }
            });

            // Password strength indicator
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                if (password.length >= 6) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else if (password.length > 0) {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });

            // Auto-resize textarea on mobile
            const addressTextarea = document.getElementById('address');
            if (addressTextarea && window.innerWidth <= 768) {
                addressTextarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = this.scrollHeight + 'px';
                });
            }

            // Smooth scroll to error messages on mobile
            const errorAlert = document.querySelector('.alert-danger');
            if (errorAlert && window.innerWidth <= 768) {
                errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            // Touch feedback for buttons
            if ('ontouchstart' in window) {
                registerBtn.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.98)';
                });
                
                registerBtn.addEventListener('touchend', function() {
                    this.style.transform = 'scale(1)';
                });
            }

            // Auto-focus first field on desktop, avoid on mobile to prevent keyboard popup
            if (window.innerWidth > 768) {
                document.getElementById('name').focus();
            }

            // Add CSS for mobile alert animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideDown {
                    from {
                        transform: translateY(-100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateY(0);
                        opacity: 1;
                    }
                }
                
                .mobile-alert {
                    animation: slideDown 0.3s ease-out;
                }
                
                /* Form validation styles */
                .form-control.is-valid {
                    border-color: #27ae60;
                    box-shadow: 0 0 0 0.2rem rgba(39, 174, 96, 0.15);
                }
                
                .form-control.is-invalid {
                    border-color: #e74c3c;
                    box-shadow: 0 0 0 0.2rem rgba(231, 76, 60, 0.15);
                }
                
                /* Improved touch targets for mobile */
                @media (max-width: 768px) {
                    .form-control, .btn {
                        min-height: 44px;
                    }
                    
                    .login-link a {
                        padding: 12px 16px;
                        display: inline-block;
                        margin: 8px 4px;
                        border-radius: 8px;
                        background: rgba(102, 126, 234, 0.1);
                        transition: all 0.3s ease;
                    }
                    
                    .login-link a:hover {
                        background: rgba(102, 126, 234, 0.2);
                        transform: translateY(-1px);
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>