<?php
require_once 'findit_db.php';
session_start(); // Moved session_start to the top
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - FindIt</title>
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
            --warning-gradient: linear-gradient(135deg, #fa709a 0%,rgb(71, 71, 69) 100%);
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
            --text-light:rgb(3, 3, 3);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg,rgb(247, 242, 242) 0%,rgb(157, 185, 231) 100%);
            min-height: 100vh;
            padding-top: 100px; /* Increased padding for potentially taller content */
            padding-bottom: 2rem; /* Add some bottom padding */
            position: relative;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            /* justify-content: center; Removed to allow scrolling for longer form */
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

        /* Enhanced Navigation (copied from login.php) */
        .navbar {
            background: rgba(45, 55, 72, 0.95); 
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
            transition: all 0.3s ease;
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
        }
        .navbar-brand { background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; color: #fff !important; font-family: 'Poppins', sans-serif; font-weight: 800; font-size: 2rem; letter-spacing: -0.5px; }
        .nav-link { color: rgba(255, 255, 255, 0.8) !important; margin: 0 15px; font-weight: 500; position: relative; transition: all 0.3s ease; }
        .nav-link::after { content: ''; position: absolute; bottom: -5px; left: 50%; width: 0; height: 2px; background: var(--primary-gradient); transition: all 0.3s ease; transform: translateX(-50%); }
        .nav-link:hover::after, .nav-link.active::after { width: 100%; }
        .nav-link:hover, .nav-link.active { color: #fff !important; transform: translateY(-2px); }
        
        /* Sign Up Form Container (adapted from login.php) */
        .signup-form-wrapper {
            padding-top: 2rem; 
            padding-bottom: 2rem;
            width: 100%;
            display: flex;
            justify-content: center;
            margin-top: 20px; /* Adjust if navbar is taller or if more space needed */
        }

        .form-container {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            padding: 2.5rem 3rem;
            width: 100%;
            max-width: 600px; /* Wider for signup form */
            box-shadow: var(--shadow-heavy);
            animation: fadeInUp 0.7s ease-out;
        }

        .form-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.2rem;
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
            color: var(--text-light);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--border-radius-sm);
            padding: 0.85rem 1rem;
            font-size: 1rem;
            color: var(--text-light);
            transition: all 0.3s ease;
        }
        .form-control::placeholder, .form-select::placeholder {
            color: #4a5568; /* Changed to a darker shade for better readability */
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(102, 126, 234, 0.5);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
            color: var(--text-light);
        }
        .form-control option {
            background-color: #2d3748; /* Dark background for dropdown options */
            color: var(--text-light);
        }
        textarea.form-control {
            min-height: 80px;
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
        .btn-submit-custom:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4); }
        
        .alert-custom {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-light);
            border-radius: var(--border-radius-sm);
            padding: 1rem 1.25rem;
            font-size: 0.95rem;
        }
        .alert-custom.alert-danger-custom { border-left: 4px solid var(--warning-gradient); }
        .alert-custom.alert-success-custom { border-left: 4px solid var(--success-gradient); }

        .password-requirements {
            font-size: 0.85rem; /* Slightly smaller */
            color: rgba(9, 9, 9, 0.7);
            margin-top: 0.5rem;
            background: rgba(0,0,0,0.1);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius-sm);
        }
        .password-requirements ul {
            padding-left: 1.2rem; /* Indent list */
            margin-bottom: 0;
        }
        .password-requirements li {
            margin-bottom: 0.2rem;
        }

        .form-footer-links { text-align: center; margin-top: 1.5rem; }
        .form-footer-links p { color: rgba(255,255,255,0.8); font-size: 0.9rem; margin-bottom: 0; }
        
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
        .form-footer-links a { color: #f093fb; font-weight: 600; text-decoration: none; transition: color 0.3s ease; }
        .form-footer-links a:hover { color: #fff; text-decoration: underline; }

        /* Animations */
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .form-control.is-invalid, .was-validated .form-control:invalid {
            border-color: var(--warning-gradient) !important; /* Use a gradient or a color from it */
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23fee140'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23fee140' stroke='none'/%3e%3c/svg%3e");
        }
        .form-control.is-valid, .was-validated .form-control:valid {
            border-color: var(--success-gradient) !important; /* Use a gradient or a color from it */
             background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2300f2fe' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
        }

        /* Remove yellow/gradient border and background for password fields on focus/validation */
        #user_password.form-control:focus,
        #confirm_password.form-control:focus,
        #user_password.form-control.is-invalid,
        #confirm_password.form-control.is-invalid,
        #user_password.form-control.is-valid,
        #confirm_password.form-control.is-valid {
            border-color: rgba(102, 126, 234, 0.5) !important; /* fallback to blue-ish */
            background-image: none !important;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15) !important;
        }

        @media (max-width: 768px) {
            .form-container {
                max-width: calc(100% - 2rem); /* Ensure some padding on smaller screens */
            }
        }
        @media (max-width: 576px) {
            .form-container {
                padding: 2rem 1.5rem;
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
                        <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="signup.php"><i class="fas fa-user-plus me-2"></i>Sign Up</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sign Up Form -->
    <div class="signup-form-wrapper">
        <div class="form-container">
            <h2 class="text-center mb-4">Create Your FindIt Account</h2>
            
            <?php 
            // session_start(); // Ensure session is started to access session messages <- REMOVE THIS LINE
            if (isset($_SESSION['error_message'])):
                 // Check if error message is a list (from validation)
                $error_is_list = is_array($_SESSION['error_message']);
            ?>
                <div class="alert alert-custom alert-danger-custom d-flex <?php echo $error_is_list ? 'flex-column' : 'align-items-center'; ?>" role="alert">
                    <div class="d-flex align-items-center mb-<?php echo $error_is_list ? '2' : '0'; ?>">
                        <i class="fas fa-times-circle me-2 fs-5"></i>
                        <strong class="me-2">Registration Failed!</strong>
                    </div>
                    <div>
                    <?php 
                        if ($error_is_list) {
                            echo '<ul>';
                            foreach ($_SESSION['error_message'] as $error) {
                                echo '<li>' . htmlspecialchars($error) . '</li>';
                            }
                            echo '</ul>';
                        } else {
                            echo htmlspecialchars($_SESSION['error_message']);
                        }
                    unset($_SESSION['error_message']);
                    ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success_message'])): ?>
                 <div class="alert alert-custom alert-success-custom d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2 fs-5"></i>
                    <div>
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message']);
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <form action="process_signup.php" method="POST" id="signupForm" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="user_name" class="form-label"><i class="fas fa-user me-2"></i>Full Name</label>
                        <input type="text" class="form-control" id="user_name" name="user_name" required placeholder="E.g., John Doe">
                        <div class="invalid-feedback">Full name must start with a capital letter and contain only letters and spaces.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label"><i class="fas fa-envelope me-2"></i>Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required placeholder="yourname@gmail.com">
                        <div class="invalid-feedback">Must be a valid, lowercase @gmail.com address.</div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="phone_number" class="form-label"><i class="fas fa-phone me-2"></i>Phone Number</label>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" required placeholder="97******** / 98********">
                        <div class="invalid-feedback">Must be 10 digits, starting with 97 or 98.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="address" class="form-label"><i class="fas fa-map-marker-alt me-2"></i>Address</label>
                        <input type="text" class="form-control" id="address" name="address" required placeholder="Your address (no special chars)">
                        <div class="invalid-feedback">Address should not contain special characters.</div>
                </div>
                </div>
                <div class="mb-3 position-relative">
                    <label for="user_password" class="form-label"><i class="fas fa-lock me-2"></i>Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="user_password" name="user_password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="user_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-requirements" id="passwordRules">
                        Password must be at least 8 characters and include:
                        <ul>
                            <li id="passLength">At least 8 characters</li>
                            <li id="passUpper">At least one uppercase letter (A-Z)</li>
                            <li id="passLower">At least one lowercase letter (a-z)</li>
                            <li id="passNumber">At least one number (0-9)</li>
                            <li id="passSpecial">At least one special character (!@#$%^&*)</li>
                        </ul>
                    </div>
                    <div class="invalid-feedback" id="passwordFeedback">Please meet all password requirements.</div>
                </div>
                <div class="mb-3 position-relative">
                    <label for="confirm_password" class="form-label"><i class="fas fa-check-double me-2"></i>Confirm Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-submit-custom">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
                <div class="form-footer-links">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 30) {
                navbar.style.background = 'rgba(45, 55, 72, 0.98)';
                navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                navbar.style.boxShadow = 'none';
            }
        });

        // Button ripple effect
        document.querySelectorAll('.btn-submit-custom').forEach(btn => {
            btn.addEventListener('click', function(e) {
                let ripple = this.querySelector('.ripple-effect');
                if (ripple) ripple.remove();
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                ripple = document.createElement('span');
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple-effect');
                this.appendChild(ripple);
                setTimeout(() => { if(ripple) ripple.remove(); }, 600);
            });
        });
        const rippleStyle = document.createElement('style');
        rippleStyle.textContent = `
            .btn-submit-custom { position: relative; overflow: hidden; }
            .ripple-effect { position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.6); transform: scale(0); animation: ripple-animation 0.6s linear; pointer-events: none; }
            @keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }
        `;
        document.head.appendChild(rippleStyle);

        // Toggle password visibility
        document.addEventListener('click', function(e) {
            if (e.target.closest('.toggle-password') || e.target.closest('.toggle-password i')) {
                const button = e.target.closest('.toggle-password');
                const targetId = button.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                const icon = button.querySelector('i');
                
                // Toggle the input type
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                
                // Toggle the eye icon
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
                
                // Keep focus on the input after clicking the button
                passwordInput.focus();
            }
        });

        // Form validation logic (combining original with Bootstrap)
        (function () {
            'use strict'
            const form = document.getElementById('signupForm');
            const passwordInput = document.getElementById('user_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const emailInput = document.getElementById('email');
            const nameInput = document.getElementById('user_name');
            const phoneInput = document.getElementById('phone_number');
            const addressInput = document.getElementById('address');

            // Password rule UI elements
            const passLength = document.getElementById('passLength');
            const passUpper = document.getElementById('passUpper');
            const passLower = document.getElementById('passLower');
            const passNumber = document.getElementById('passNumber');
            const passSpecial = document.getElementById('passSpecial');
            const passwordFeedback = document.getElementById('passwordFeedback');

            function validatePasswordRules(password) {
                let isValid = true;
                
                // Simply validate without UI changes
                if (password.length < 8) isValid = false;
                if (!/[A-Z]/.test(password)) isValid = false;
                if (!/[a-z]/.test(password)) isValid = false;
                if (!/[0-9]/.test(password)) isValid = false;
                if (!/[!@#$%^&*]/.test(password)) isValid = false;
                
                return isValid;
            }

            passwordInput.addEventListener('input', function() {
                const isValid = validatePasswordRules(this.value);
                if (this.value.length > 0) {
                    if (isValid) {
                        this.classList.remove('is-invalid');
                        passwordFeedback.style.display = 'none';
                    } else {
                        this.classList.add('is-invalid');
                        passwordFeedback.style.display = 'block';
                        passwordFeedback.textContent = 'Please meet all password requirements.';
                    }
                } else {
                    this.classList.remove('is-invalid');
                    passwordFeedback.style.display = 'none';
                }
                // Also re-validate confirm password
                if (confirmPasswordInput.value.length > 0) {
                    validateConfirmPassword();
                }
            });

            function validateConfirmPassword() {
                if (passwordInput.value !== confirmPasswordInput.value) {
                    confirmPasswordInput.classList.add('is-invalid');
                    return false;
                } else if (confirmPasswordInput.value.length > 0) {
                    confirmPasswordInput.classList.remove('is-invalid');
                    return true;
                } else {
                    confirmPasswordInput.classList.remove('is-invalid');
                    return false; // Not valid if empty
                }
            }
            confirmPasswordInput.addEventListener('input', validateConfirmPassword);


            form.addEventListener('submit', function (event) {
                let overallFormValid = true;

                // Reset all custom validation states
                [nameInput, emailInput, phoneInput, addressInput, passwordInput, confirmPasswordInput].forEach(input => {
                    input.classList.remove('is-invalid', 'is-valid');
                    if(input.nextElementSibling && input.nextElementSibling.classList.contains('invalid-feedback')) {
                       // Keep default message for Bootstrap
                    }
                });

                // Validate name
                if (!/^[A-Z][a-zA-Z\s]+$/.test(nameInput.value.trim())) {
                    nameInput.classList.add('is-invalid');
                    overallFormValid = false;
                } else { nameInput.classList.add('is-valid'); }

                // Validate email
                if (!/^[a-z0-9._%+-]+@gmail\.com$/.test(emailInput.value)) {
                    emailInput.classList.add('is-invalid');
                    overallFormValid = false;
                } else { emailInput.classList.add('is-valid'); }

                // Validate phone
                if (!/^(97|98)[0-9]{8}$/.test(phoneInput.value)) {
                    phoneInput.classList.add('is-invalid');
                    overallFormValid = false;
                } else { phoneInput.classList.add('is-valid'); }

                // Validate address (no special characters - basic check)
                if (/[^a-zA-Z0-9\s,-]/.test(addressInput.value)) { // Allow letters, numbers, space, comma, hyphen
                    addressInput.classList.add('is-invalid');
                     addressInput.nextElementSibling.textContent = 'Address contains invalid characters.';
                    overallFormValid = false;
                } else { addressInput.classList.add('is-valid'); }

                // Validate password rules
                if (!validatePasswordRules(passwordInput.value)) {
                    passwordInput.classList.add('is-invalid');
                    passwordFeedback.style.display = 'block';
                    passwordFeedback.textContent = 'Please meet all password requirements.';
                    overallFormValid = false;
                } else {
                     passwordInput.classList.add('is-valid');
                     passwordFeedback.style.display = 'none';
                }

                // Validate confirm password
                if (!validateConfirmPassword()) {
                    confirmPasswordInput.classList.add('is-invalid');
                    overallFormValid = false;
                }

                if (!form.checkValidity() || !overallFormValid) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        })()
    </script>
</body>
</html> 