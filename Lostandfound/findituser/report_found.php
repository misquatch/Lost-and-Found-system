<?php
date_default_timezone_set('Asia/Kathmandu'); // Set the timezone for all date/time functions
require_once 'findit_db.php';

// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to report a found item.";
    header("Location: login.php");
    exit();
}

// Fetch categories from database
$categories_query = "SELECT category_id, category_name, description FROM category";
$categories_result = $conn->query($categories_query);

// Fetch status options
$status_query = "SELECT status_id, applies_to FROM item_status WHERE applies_to = 'found'";
$status_result = $conn->query($status_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Found Item - FindIt</title>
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
            --danger-gradient: linear-gradient(135deg, #f77062 0%, #fe5196 100%);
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
            padding-top: 100px; 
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
        .form-container-wrapper {
            max-width: 850px;
            margin: 0 auto 3rem auto;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: var(--border-radius);
            padding: 2.5rem 3rem;
            box-shadow: var(--shadow-heavy);
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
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
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 10px;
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
            flex-wrap: wrap;
        }
        .preview-image {
            width: 100px;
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
            width: 100%;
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
         .alert-success {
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
                            <li><a class="dropdown-item" href="report_lost.php"><i class="fas fa-exclamation-triangle me-2"></i>Report Lost Item</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item active" href="report_found.php"><i class="fas fa-check-circle me-2"></i>Report Found Item</a></li>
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

    <!-- Report Found Form -->
    <div class="container form-container-wrapper">
         <h1 class="page-title">Report a Found Item</h1>
        <div class="form-container">
            <?php if (isset($_SESSION['success_message'])): ?>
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

            <form action="process_found.php" method="POST" enctype="multipart/form-data" id="foundItemForm" onsubmit="return validateForm()">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label"><i class="fas fa-tags me-1"></i>Category</label>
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
                        <label for="contact_preference" class="form-label"><i class="fas fa-phone-alt me-1"></i>Contact Preference</label>
                        <select class="form-select" id="contact_preference" name="contact_preference" required>
                            <option value="both">Both Email and Phone</option>
                            <option value="email">Email Only</option>
                            <option value="phone">Phone Only</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label"><i class="fas fa-align-left me-1"></i>Description of Item</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required placeholder="E.g., Blue Jansport backpack, Red iPhone 12 with a small crack..." maxlength="250"></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="date_found" class="form-label"><i class="fas fa-calendar-alt me-2"></i>Date Found</label>
                        <?php
                            $today = date('Y-m-d');
                            $one_month_ago = date('Y-m-d', strtotime('-1 month'));
                        ?>
                        <input type="date" class="form-control" id="date_found" name="date_found" 
                               value="<?php echo $today; ?>" 
                               max="<?php echo $today; ?>" 
                               min="<?php echo $one_month_ago; ?>" 
                               required>
                        <div class="invalid-feedback">Please select the date the item was found.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="time_found" class="form-label"><i class="fas fa-clock me-2"></i>Time Found</label>
                        <input type="time" class="form-control" id="time_found" name="time_found" required>
                        <div class="invalid-feedback" id="time_found_feedback">Please enter a valid time.</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="location_found" class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Location Where Item Was Found</label>
                    <input type="text" class="form-control" id="location_found" name="location_found" required placeholder="E.g., University Cafeteria, Library 2nd Floor, City Park Bench...">
                </div>
                 <div class="mb-3">
                    <label for="current_location" class="form-label"><i class="fas fa-location-arrow me-1"></i>Current Location of Item</label>
                    <input type="text" class="form-control" id="current_location" name="current_location" required placeholder="E.g., My Dorm Room 101, Handed to Campus Security, At Home...">
                </div>
               
                <div class="mb-4">
                    <label for="images" class="form-label"><i class="fas fa-images me-1"></i>Upload Image</label>
                    <input type="file" class="form-control" id="images" name="images[]" accept="image/jpeg, image/png, image/gif" multiple>
                    <small class="form-text text-muted">You can upload PNG, JPG, GIF images.</small>
                    <div id="imagePreview" class="image-preview-container"></div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-submit-report"><i class="fas fa-check-circle me-2"></i>Submit Found Report</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                if (window.scrollY > 50) {
                    navbar.style.background = 'rgba(45, 55, 72, 0.98)';
                    navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
                } else {
                    navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                    navbar.style.boxShadow = 'none';
                }
            }
        });
        
        // Form container fade-in animation
        const formContainer = document.querySelector('.form-container');
        if(formContainer) {
            formContainer.style.opacity = '0';
            setTimeout(() => {
                 formContainer.style.opacity = '1';
            }, 100);
        }
        
        // Function to dynamically set the max time based on the selected date
        function updateTimeConstraint() {
            const dateFoundInput = document.getElementById('date_found');
            const timeFoundInput = document.getElementById('time_found');
            
            const now = new Date();
            // Format today's date as YYYY-MM-DD to match the input value
            const today_YMD = now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2) + '-' + ('0' + now.getDate()).slice(-2);

            if (dateFoundInput.value === today_YMD) {
                // If today is selected, set max time to current time and reset value if invalid
                const currentTime_HHMM = ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2);
                timeFoundInput.setAttribute('max', currentTime_HHMM);
                if (timeFoundInput.value > currentTime_HHMM) {
                    timeFoundInput.value = ''; // Reset time if it's in the future
                }
            } else {
                // If a past date is selected, remove the max time constraint
                timeFoundInput.removeAttribute('max');
            }
        }

                // Form validation
        function validateForm() {
            // Clear previous validation states
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

            const requiredFields = [
                { element: document.getElementById('category_id'), name: 'Category' },
                { element: document.getElementById('description'), name: 'Description' },
                { element: document.getElementById('date_found'), name: 'Date Found' },
                { element: document.getElementById('time_found'), name: 'Time Found' },
                { element: document.getElementById('location_found'), name: 'Location Found' },
                { element: document.getElementById('current_location'), name: 'Current Location' },
                { element: document.getElementById('contact_preference'), name: 'Contact Preference' }
            ];

            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.element.value || (field.element.type === 'select-one' && field.element.value === '')) {
                    field.element.classList.add('is-invalid');
                    isValid = false;
                }
            });

            // Date and Time validation (as a fallback)
        const dateFoundInput = document.getElementById('date_found');
        const timeFoundInput = document.getElementById('time_found');
            const timeFeedback = document.getElementById('time_found_feedback');

            if (dateFoundInput.value && timeFoundInput.value) {
                const selectedDate = new Date(dateFoundInput.value + 'T00:00:00');
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

                if (selectedDate.getTime() === today.getTime()) {
                    const selectedTime = timeFoundInput.value;
                    const currentTime = now.toTimeString().slice(0, 5);

                    if (selectedTime > currentTime) {
                    timeFoundInput.classList.add('is-invalid');
                        timeFeedback.textContent = 'The time cannot be in the future for today\'s date.';
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                const firstInvalid = document.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
                return false;
            }
            
            return true;
        }

        // Add event listeners
        document.getElementById('date_found').addEventListener('change', () => {
            updateTimeConstraint();
            validateForm();
        });
        document.getElementById('time_found').addEventListener('change', validateForm);

        // Image preview functionality
        document.getElementById('images').addEventListener('change', function(event) {
            const previewContainer = document.getElementById('imagePreview');
            previewContainer.innerHTML = ''; // Clear previous previews

            if (event.target.files.length > 3) {
                alert('You can only upload a maximum of 3 images.');
                // Optionally clear the file input
                event.target.value = ''; 
                return;
            }

            for (const file of event.target.files) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.classList.add('preview-image');
                    previewContainer.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Fetch notifications and set initial time constraint on page load
        function fetchNotifications() {
            fetch('notification_fetch.php')
                .then(response => response.json())
                .then(data => {
                    const count = data.unread_count;
                    const countElement = document.getElementById('notification-count');
                    if (count > 0) {
                        countElement.textContent = count;
                        countElement.style.display = 'inline-block';
                    } else {
                        countElement.style.display = 'none';
                    }
                })
                .catch(error => console.error('Error fetching notifications:', error));
        }

        document.addEventListener('DOMContentLoaded', () => {
            fetchNotifications();
            updateTimeConstraint();
        });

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