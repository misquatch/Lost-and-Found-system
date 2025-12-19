<?php
date_default_timezone_set('Asia/Kathmandu');
require_once 'findit_db.php';

// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to report a lost item.";
    header("Location: login.php");
    exit();
}

// Fetch categories from database
$categories_query = "SELECT category_id, category_name, description FROM category";
$categories_result = $conn->query($categories_query);

// Fetch status options
$status_query = "SELECT status_id, applies_to FROM item_status WHERE applies_to = 'lost'";
$status_result = $conn->query($status_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Lost Item - FindIt</title>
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
            --danger-gradient: linear-gradient(135deg, #f77062 0%, #fe5196 100%); /* Added for error alerts */
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --shadow-light: 0 8px 32px rgba(0, 0, 0, 0.1);
            --shadow-heavy: 0 20px 60px rgba(0, 0, 0, 0.15);
            --text-primary: #2d3748;
            --text-secondary: #718096;
            --border-radius: 20px;
            --input-bg: rgba(248, 250, 252, 0.9);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-top: 100px; /* Increased slightly for navbar + page title */
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.2) 0%, transparent 40%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.2) 0%, transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(120, 219, 255, 0.15) 0%, transparent 40%);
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

        /* Page Title */
        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 2.5rem;
            animation: fadeInUp 0.8s ease-out;
        }
        
        /* Enhanced Form Container */
        .form-container-wrapper { /* Added wrapper for centering and potential max-width */
            max-width: 850px;
            margin: 0 auto 3rem auto; /* Centered with bottom margin */
        }

        .form-container {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: var(--border-radius);
            padding: 2.5rem 3rem; /* Increased padding */
            box-shadow: var(--shadow-heavy);
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0; /* For animation */
        }

        /* Form Elements Styling */
        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control,
        .form-select {
            background: var(--input-bg);
            border: 1px solid rgba(0,0,0,0.1); /* Subtle border */
            border-radius: 10px; /* Softer radius */
            padding: 0.8rem 1rem;
            font-size: 1rem;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            background: white;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
            outline: none;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        /* Image Preview */
        .image-preview-container {
            display: flex;
            gap: 1rem;
            margin-top: 0.75rem;
            flex-wrap: wrap; /* Allow wrapping */
        }
        .preview-image {
            width: 100px; /* Fixed size */
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid var(--glass-border);
            box-shadow: var(--shadow-light);
            transition: transform 0.3s ease;
        }
        .preview-image:hover {
            transform: scale(1.05);
        }


        /* Enhanced Button (Submit) */
        .btn-submit-report {
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            padding: 12px 28px;
            font-size: 1.05rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            width: 100%; /* Make button full width within its column */
            margin-top: 1rem;
        }

        .btn-submit-report::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s;
        }

        .btn-submit-report:hover::before {
            left: 100%;
        }

        .btn-submit-report:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.45);
            color: white;
        }
        
        /* Alerts */
        .alert {
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            box-shadow: var(--shadow-light);
            border: none;
        }
        .alert i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }
        .alert-danger {
            background: var(--danger-gradient);
            color: white;
        }
         .alert-success { /* For consistency if success messages appear here */
            background: var(--success-gradient);
            color: white;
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
        
        /* Responsive */
        @media (max-width: 768px) {
            body { padding-top: 80px; }
            .navbar { padding: 0.8rem 1rem; }
            .page-title { font-size: 2.2rem; margin-bottom: 2rem; }
            .form-container { padding: 2rem 1.5rem; }
        }

    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="home.php"><i class="fas fa-map-marker-alt me-2"></i>FindIt</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="home.php"><i class="fas fa-home me-2"></i>Home</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="reportDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-flag me-2"></i>Report
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="reportDropdown">
                            <li><a class="dropdown-item active" href="report_lost.php"><i class="fas fa-exclamation-triangle me-2"></i>Report Lost Item</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="report_found.php"><i class="fas fa-check-circle me-2"></i>Report Found Item</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="browse.php"><i class="fas fa-search me-2"></i>Browse Items</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="messages.php"><i class="fas fa-envelope me-2"></i>Messages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notification.php"><i class="fas fa-bell me-2"></i>Notifications <span class="badge bg-danger" id="notification-count"></span></a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="nav-link navbar-welcome-message"><i class="fas fa-user me-2"></i>User, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Report Lost Form -->
    <div class="container form-container-wrapper">
         <h1 class="page-title">Report a Lost Item</h1>
        <div class="form-container">
            <?php if (isset($_SESSION['success_message'])): ?> <!-- Assuming success messages might appear here -->
                <div class="alert alert-success mb-4">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    echo htmlspecialchars($_SESSION['success_message']);
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger mb-4">
                    <i class="fas fa-times-circle"></i>
                    <?php 
                    echo htmlspecialchars($_SESSION['error_message']);
                    unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>

            <form action="process_lost.php" method="POST" enctype="multipart/form-data" id="reportLostForm">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label"><i class="fas fa-tags me-1"></i>Category <span class="text-danger">*</span></label>
                    <select class="form-select" id="category_id" name="category_id" required>
                            <option value="" disabled selected>Select Category...</option>
                        <?php
                            if ($categories_result->num_rows > 0) {
                        while ($category = $categories_result->fetch_assoc()) {
                            $desc = $category['description'] ? htmlspecialchars($category['description']) : '';
                            echo "<option value='" . $category['category_id'] . "' title='" . $desc . "'>" . htmlspecialchars($category['category_name']) . "</option>";
                                }
                            } else {
                                echo "<option value='' disabled>No categories available</option>";
                        }
                        ?>
                    </select>
                    </div>
                     <div class="col-md-6 mb-3">
                        <label for="contact_preference" class="form-label"><i class="fas fa-phone-alt me-1"></i>Contact Preference <span class="text-danger">*</span></label>
                        <select class="form-select" id="contact_preference" name="contact_preference" required>
                            <option value="both">Both Email and Phone</option>
                            <option value="email">Email Only</option>
                            <option value="phone">Phone Only</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label"><i class="fas fa-align-left me-1"></i>Description <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="description" name="description" rows="3" required placeholder="E.g., Black leather wallet, iPhone 13 Pro blue..." maxlength="250"></textarea>
                </div>
                <div class="mb-3">
                    <label for="distinguishing_features" class="form-label"><i class="fas fa-star me-1"></i>Distinguishing Features</label>
                    <textarea class="form-control" id="distinguishing_features" name="distinguishing_features" rows="2" placeholder="E.g., small scratch near logo, custom sticker, initials, etc."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="date_lost" class="form-label"><i class="fas fa-calendar-alt me-2"></i>Date Lost</label>
                        <?php
                            $today = date('Y-m-d');
                            $one_month_ago = date('Y-m-d', strtotime('-1 month'));
                        ?>
                        <input type="date" class="form-control" id="date_lost" name="date_lost" 
                               value="<?php echo $today; ?>" 
                               max="<?php echo $today; ?>" 
                               min="<?php echo $one_month_ago; ?>" 
                               required>
                        <div class="invalid-feedback">Please select the date the item was lost.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="time_lost" class="form-label"><i class="fas fa-clock me-2"></i>Time Lost</label>
                        <input type="time" class="form-control" id="time_lost" name="time_lost" required>
                        <div class="invalid-feedback" id="time_lost_feedback">Please enter a valid time.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="location_lost" class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Location Lost <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="location_lost" name="location_lost" required placeholder="E.g., Central Park, Library Room 302, Bus #7 route...">
                </div>
               
                <div class="mb-4"> <!-- Increased bottom margin -->
                    <label for="images" class="form-label"><i class="fas fa-images me-1"></i>Upload Image <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="images" name="images[]" accept="image/jpeg, image/png, image/gif" multiple required>
                    <small class="form-text text-muted">You can upload PNG, JPG, GIF images.</small>
                    <div id="imagePreview" class="image-preview-container"></div>
                </div>
                <div class="text-center"> <!-- Centering the button -->
                    <button type="submit" class="btn btn-submit-report"><i class="fas fa-paper-plane me-2"></i>Submit Lost Report</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (navbar) { // Ensure navbar exists
                if (window.scrollY > 50) {
                    navbar.style.background = 'rgba(45, 55, 72, 0.98)';
                    navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
                } else {
                    navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                    navbar.style.boxShadow = 'none';
                }
            }
        });

        // Button ripple effect
        document.querySelectorAll('.btn-submit-report').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const existingRipple = this.querySelector('.ripple-effect');
                if(existingRipple) existingRipple.remove();

                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple-effect');
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });
        if (!document.getElementById('ripple-effect-style')) {
            const rippleStyle = document.createElement('style');
            rippleStyle.id = 'ripple-effect-style';
            rippleStyle.textContent = `
                .btn-submit-report { position: relative; overflow: hidden; }
                .ripple-effect { position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.6); transform: scale(0); animation: ripple-animation 0.6s linear; pointer-events: none; }
                @keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }
            `;
            document.head.appendChild(rippleStyle);
        }
        
        // Form container fade-in animation
        const formContainer = document.querySelector('.form-container');
        if(formContainer) {
            formContainer.style.opacity = '0'; // Initial state for animation
            setTimeout(() => { // Start animation after a slight delay
                 formContainer.style.opacity = '1';
                 formContainer.style.transform = 'translateY(0)'; // Already set by fadeInUp animation in CSS
            }, 100);
        }


        // Image preview functionality
        const imageUpload = document.getElementById('images');
        const imagePreview = document.getElementById('imagePreview');

        if(imageUpload && imagePreview) {
            imageUpload.addEventListener('change', function(e) {
                imagePreview.innerHTML = ''; // Clear existing previews
                const files = this.files;
                if (files) {
                    const maxFiles = 3;
                    for (let i = 0; i < Math.min(files.length, maxFiles); i++) {
                        const file = files[i];
                        if (!file.type.startsWith('image/')){ continue } // Skip non-images

                        const reader = new FileReader();
                        reader.onload = function(event) {
                            const imgElement = document.createElement('img');
                            imgElement.src = event.target.result;
                            imgElement.alt = file.name;
                            imgElement.className = 'preview-image';
                            imagePreview.appendChild(imgElement);
                        }
                        reader.readAsDataURL(file);
                    }
                    if (files.length > maxFiles) {
                        alert('You can only upload a maximum of ' + maxFiles + ' images.');
                        // Optionally, reset the file input or slice the FileList
                        // This requires creating a new FileList, which is a bit complex
                    }
                }
            });
        }

        // Form validation
        function validateForm() {
            // Clear previous validation states
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
                const requiredFields = [
                    { element: document.getElementById('category_id'), name: 'Category' },
                    { element: document.getElementById('description'), name: 'Description' },
                    { element: document.getElementById('date_lost'), name: 'Date Lost' },
                    { element: document.getElementById('time_lost'), name: 'Time Lost' },
                    { element: document.getElementById('location_lost'), name: 'Location Lost' },
                { element: document.getElementById('contact_preference'), name: 'Contact Preference' }
                ];

                let isValid = true;
                
                requiredFields.forEach(field => {
                if (!field.element.value || (field.element.type === 'select-one' && field.element.value === '')) {
                    field.element.classList.add('is-invalid');
                    isValid = false;
                }
            });

            // Date and Time validation
            const dateLostInput = document.getElementById('date_lost');
            const timeLostInput = document.getElementById('time_lost');
            const timeFeedback = document.getElementById('time_lost_feedback');

            if (dateLostInput.value && timeLostInput.value) {
                const selectedDate = new Date(dateLostInput.value + 'T00:00:00');
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate()); // Today at 00:00

                if (selectedDate.getTime() === today.getTime()) {
                    const selectedTime = timeLostInput.value; // HH:MM
                    const currentTime = now.toTimeString().slice(0, 5); // HH:MM from current time

                    if (selectedTime > currentTime) {
                        timeLostInput.classList.add('is-invalid');
                        timeFeedback.textContent = 'The time cannot be in the future for today\'s date.';
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                // Find the first invalid field and scroll to it for better UX
                const firstInvalid = document.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
                return false;
            }
            
            return true;
        }

        // Add event listeners to validate date/time together
        document.getElementById('date_lost').addEventListener('change', validateForm);
        document.getElementById('time_lost').addEventListener('change', validateForm);

    </script>

    <!-- Modern Footer -->
    <footer class="footer-section py-5 mt-5 bg-dark text-white">
        <div class="container">
            <div class="row g-4">
                <!-- About Column -->
                <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                    <h5 class="text-uppercase mb-4">About FindIt</h5>
                    <p class="text-muted">FindIt is a community-driven platform that helps people reunite with their lost belongings through a simple and efficient system.</p>
                    <div class="social-links mt-4">
                        <a href="https://www.facebook.com/" target="_blank" class="text-white me-3" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://twitter.com/" target="_blank" class="text-white me-3" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="https://www.instagram.com/" target="_blank" class="text-white me-3" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.linkedin.com/" target="_blank" class="text-white" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6 mb-4 mb-lg-0">
                    <h5 class="text-uppercase mb-4">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="home.php" class="text-muted text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="browse.php" class="text-muted text-decoration-none">Browse Items</a></li>
                        <li class="mb-2"><a href="about.php" class="text-muted text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-muted text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                
                <!-- Help & Support -->
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase mb-4">Help & Support</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-muted text-decoration-none">FAQ</a></li>
                        <li class="mb-2"><a href="#" class="text-muted text-decoration-none">How It Works</a></li>
                        <li class="mb-2"><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        <li class="mb-2"><a href="terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                    </ul>
                </div>
                
                <!-- Contact Info -->
                <div class="col-lg-3 col-md-6">
                    <h5 class="text-uppercase mb-4">Contact Us</h5>
                    <ul class="list-unstyled text-muted">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                            Minbhawan, Kathmandu, Nepal
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2 text-primary"></i>
                            <a href="tel:+9779821896820 +9779869388723" class="text-muted text-decoration-none">+977 9821896820, +977 9869388723</a>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2 text-primary"></i>
                            <a href="mailto:info@findit.com.np?subject=Inquiry%20from%20FindIt%20Website" class="text-muted text-decoration-none">info@findit.com.np</a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4 border-secondary">
            
            <!-- Copyright -->
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> FindIt. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="mb-0 text-muted">Made with <i class="fas fa-heart text-danger"></i> in Nepal</p>
                </div>
            </div>
        </div>
    </footer>

    <style>
        .footer-section {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .footer-section h5 {
            color: #fff;
            font-weight: 600;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 10px;
        }
        .footer-section h5::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 2px;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
        }
        .footer-section .social-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        .footer-section .social-links a:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            transform: translateY(-3px);
            color: #fff;
        }
        .footer-section a.text-muted:hover {
            color: #fff !important;
            padding-left: 5px;
            text-decoration: none;
        }
        .footer-section .text-muted {
            color: #a8a8b3 !important;
            transition: all 0.3s ease;
        }
    </style>
</body>
</html> 