<?php
require_once 'findit_db.php';

// Check if user is already logged in
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --shadow-light: 0 8px 32px rgba(0, 0, 0, 0.1);
            --shadow-heavy: 0 20px 60px rgba(0, 0, 0, 0.15);
            --text-primary: #2d3748;
            --text-secondary: #718096;
            --border-radius: 20px;
            --border-radius-sm: 12px;
            --input-bg: rgba(240, 242, 245, 0.9);
            --text-light:rgb(0, 0, 0);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-top: 80px; 
            position: relative;
            overflow-x: hidden;
            display: flex; /* For centering form */
            flex-direction: column; /* For centering form */
            align-items: center; /* For centering form */
            justify-content: center; /* For centering form */
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        /* Enhanced Navigation */
        .navbar {
            background: rgba(45, 55, 72, 0.95); 
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
            transition: all 0.3s ease;
            width: 100%; /* Ensure navbar spans full width */
            position: fixed; /* Fix navbar to top */
            top: 0;
            left: 0;
            z-index: 1030;
        }

        .navbar-brand {
            color: #fff !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 800;
            font-size: 2rem;
            letter-spacing: -0.5px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            margin: 0 15px;
            font-weight: 500;
            position: relative;
            transition: all 0.3s ease;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary-gradient);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #fff !important;
            transform: translateY(-2px);
        }
        
        /* Login Form Container */
        .login-form-wrapper {
            padding-top: 2rem; /* Add some space below fixed navbar */
            padding-bottom: 2rem;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .form-container {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            padding: 2.5rem 3rem;
            width: 100%;
            max-width: 480px; /* Increased max-width slightly */
            box-shadow: var(--shadow-heavy);
            animation: fadeInUp 0.7s ease-out;
            margin-top: 1rem; /* Adjusted margin */
        }

        .form-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.2rem; /* Adjusted size */
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 2rem;
            text-align: center;
            background: var(--dark-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-label {
            font-weight: 500;
            color:rgb(12, 12, 12); /* Changed to dark color for visibility */
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.15); /* Semi-transparent white */
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--border-radius-sm);
            padding: 0.85rem 1rem;
            font-size: 1rem;
            color: var(--text-light);
            transition: all 0.3s ease;
        }
        .form-control::placeholder {
            color: #4a5568; /* Changed to a darker shade for better readability */
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(102, 126, 234, 0.5); /* Accent color focus */
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
            color: var(--text-light);
        }

        .form-check-input {
            background-color: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.4);
        }
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        .form-check-label {
            color: #2d3748; /* Changed to dark color for visibility */
            font-size: 0.9rem;
        }

        .btn-submit-custom {
            background: var(--primary-gradient);
            border: none;
            border-radius: var(--border-radius-sm);
            color: white;
            font-weight: 600;
            padding: 0.85rem 1.5rem;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 1rem;
            box-shadow: var(--shadow-light);
        }

        .btn-submit-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .alert-custom {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-light);
            border-radius: var(--border-radius-sm);
            padding: 1rem 1.25rem;
            font-size: 0.95rem;
        }
        .alert-custom.alert-danger-custom {
            border-left: 4px solid var(--warning-gradient);
        }
        .alert-custom.alert-success-custom {
             border-left: 4px solid var(--success-gradient);
        }

        .form-footer-links {
            text-align: center;
            margin-top: 1.5rem;
        }
        .form-footer-links p {
            color: #2d3748; /* Changed to dark color for visibility */
            font-size: 0.9rem;
            margin-bottom: 0;
        }
        .form-footer-links a {
            color: #764ba2; /* More visible accent color */
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .form-footer-links a:hover {
            color: #4facfe;
            text-decoration: underline;
        }

        /* Password toggle button */
        .toggle-password {
            border-top-left-radius: 0 !important;
            border-bottom-left-radius: 0 !important;
            background-color: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
            color: var(--text-light) !important;
        }
        .toggle-password:hover {
            background-color: rgba(255, 255, 255, 0.25) !important;
        }
        .toggle-password i {
            transition: opacity 0.3s ease;
        }
        .toggle-password.active i.fa-eye {
            display: none;
        }
        .toggle-password:not(.active) i.fa-eye-slash {
            display: none;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 576px) {
            .form-container {
                padding: 2rem 1.5rem;
                margin-left: 1rem;
                margin-right: 1rem;
            }
            .form-container h2 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="home.php">FindIt</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="home.php"><i class="fas fa-home me-2"></i>Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-2"></i>About</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="signup.php"><i class="fas fa-user-plus me-2"></i>Sign Up</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Login Form -->
    <div class="login-form-wrapper">
        <div class="form-container">
            <h2 class="text-center mb-4">Login to FindIt</h2>
            <?php if (isset($_SESSION['error_message'])):
                // Determine if the error is about invalid credentials to show a more specific icon/message
                $is_credential_error = stripos($_SESSION['error_message'], 'invalid') !== false || stripos($_SESSION['error_message'], 'incorrect') !== false;
            ?>
                <div class="alert alert-custom alert-danger-custom d-flex align-items-center" role="alert">
                    <i class="fas <?php echo $is_credential_error ? 'fa-shield-virus' : 'fa-exclamation-triangle'; ?> me-2 fs-5"></i>
                    <div>
                        <?php 
                        echo $_SESSION['error_message'];
                        unset($_SESSION['error_message']);
                        ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success_message'])):
                // Check if success message is for registration
                $is_registration_success = stripos($_SESSION['success_message'], 'registered successfully') !== false;
            ?>
                <div class="alert alert-custom alert-success-custom d-flex align-items-center" role="alert">
                     <i class="fas <?php echo $is_registration_success ? 'fa-user-check' : 'fa-check-circle'; ?> me-2 fs-5"></i>
                    <div>
                        <?php 
                        echo $_SESSION['success_message'];
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                </div>
            <?php endif; ?>
            <form action="process_login.php" method="POST" id="loginForm" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label"><i class="fas fa-envelope me-2"></i>Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="e.g., user@example.com" required>
                    <div class="invalid-feedback">Please enter a valid email address.</div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label"><i class="fas fa-lock me-2"></i>Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required minlength="8">
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                            <i class="fas fa-eye-slash"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback">Password must be at least 8 characters.</div>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
                <button type="submit" class="btn btn-submit-custom">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
                <div class="form-footer-links">
                    <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced navbar scroll effect (from home.php)
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 30) { // Adjusted threshold for login page as content is less
                navbar.style.background = 'rgba(45, 55, 72, 0.98)';
                navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                navbar.style.boxShadow = 'none';
            }
        });

        // Toggle password visibility
        document.addEventListener('click', function(e) {
            if (e.target.closest('.toggle-password') || e.target.closest('.toggle-password i')) {
                const button = e.target.closest('.toggle-password');
                const passwordInput = button.parentElement.querySelector('input');
                const icon = button.querySelector('i');
                
                // Toggle the input type
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                
                // Toggle the eye icon
                button.classList.toggle('active');
                
                // Keep focus on the input after clicking the button
                passwordInput.focus();
            }
        });

        // Button ripple effect (from home.php)
        document.querySelectorAll('.btn-submit-custom').forEach(btn => {
            btn.addEventListener('click', function(e) {
                let ripple = this.querySelector('.ripple');
                if (ripple) ripple.remove();

                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple = document.createElement('span');
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple-effect'); // Unique class for this effect
                this.appendChild(ripple);
                
                setTimeout(() => {
                    if(ripple) ripple.remove();
                }, 600);
            });
        });

        const rippleStyle = document.createElement('style');
        rippleStyle.textContent = `
            .btn-submit-custom {
                position: relative;
                overflow: hidden;
            }
            .ripple-effect {
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.6);
                transform: scale(0);
                animation: ripple-animation 0.6s linear;
                pointer-events: none;
            }
            @keyframes ripple-animation {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(rippleStyle);

        // Form validation using Bootstrap's built-in validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('#loginForm')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
                })
        })()
    </script>
</body>
</html> 