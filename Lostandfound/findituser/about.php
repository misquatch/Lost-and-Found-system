<?php
require_once 'findit_db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - FindIt</title>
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
            --text-primary: #2d3748; /* Dark gray for primary text */
            --text-secondary: #718096; /* Lighter gray for secondary text */
            --text-light: #f8f9fa; /* Light text for dark backgrounds */
            --bg-light: #f5f7fa;
            --bg-dark-transparent: rgba(45, 55, 72, 0.95); /* For navbar */
            --glass-bg: rgba(255, 255, 255, 0.85); /* Slightly less transparent for content cards */
            --glass-border: rgba(255, 255, 255, 0.25);
            --shadow-light: 0 8px 32px rgba(0, 0, 0, 0.08);
            --shadow-heavy: 0 15px 45px rgba(0, 0, 0, 0.12);
            --border-radius: 20px;
            --border-radius-sm: 15px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--bg-light) 0%, #c3cfe2 100%);
            color: var(--text-primary);
            line-height: 1.7;
            padding-top: 80px; /* For fixed navbar */
            position: relative;
            overflow-x: hidden;
            min-height: 100vh;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 15% 85%, rgba(120, 119, 198, 0.15) 0%, transparent 35%),
                radial-gradient(circle at 85% 15%, rgba(255, 119, 198, 0.15) 0%, transparent 35%),
                radial-gradient(circle at 50% 50%, rgba(120, 219, 255, 0.1) 0%, transparent 30%);
            pointer-events: none;
            z-index: -1;
        }

        /* Enhanced Navigation (Consistent with other pages) */
        .navbar {
            background: var(--bg-dark-transparent);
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

        /* General Page Structure */
        .page-container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* About Page Specific Styles */
        .about-hero-section {
            background: var(--primary-gradient);
            padding: 4rem 0;
            color: var(--text-light);
            text-align: center;
            margin-bottom: 3rem; /* Spacing before content cards */
            border-radius: 0 0 var(--border-radius) var(--border-radius); /* Rounded bottom corners */
            box-shadow: var(--shadow-heavy);
        }

        .about-hero-section h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease-out;
        }

        .about-hero-section .lead {
            font-size: 1.3rem;
            font-weight: 400;
            max-width: 750px;
            margin: 0 auto 1.5rem auto;
            opacity: 0.9;
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }
        
        .about-tagline {
            font-size: 1.1rem;
            font-weight: 500;
            color: rgba(255,255,255,0.85);
            margin-top: 1.5rem;
            animation: fadeInUp 0.8s ease-out 0.4s both;
        }

        .content-section {
            padding: 3rem 0;
        }

        .content-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-heavy);
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .content-card h2, .content-card h3 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }
        .content-card h2 {
             font-size: 2.2rem;
        }
         .content-card h3 {
             font-size: 1.5rem;
             margin-top: 2rem; /* Space before sub-headings if any */
        }

        .content-card p, .content-card li {
            color: var(--text-secondary);
            font-size: 1.05rem;
            margin-bottom: 1rem;
        }
        .content-card ul {
            list-style: none;
            padding-left: 0;
        }
        .content-card ul li {
            position: relative;
            padding-left: 25px; /* Space for icon */
            margin-bottom: 0.8rem;
        }
        .content-card ul li i {
            position: absolute;
            left: 0;
            top: 4px;
            color: #667eea;
        }

        .feature-item {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: inline-block;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .feature-item h4 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .team-member {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .team-member img {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-light);
            border: 3px solid white;
            object-fit: cover;
        }
        .team-member h5 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.15rem;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        .team-member p {
            font-size: 0.95rem;
            color: var(--text-secondary);
        }
        
        .contact-info p {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        .contact-info i {
            margin-right: 0.75rem;
            color: #667eea;
            width: 20px; /* Align icons */
        }

        .values-section .content-card {
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
        }

        .value-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 2rem;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius-sm);
            padding: 1.5rem;
            box-shadow: var(--shadow-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .value-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-heavy);
        }
        .value-icon {
            font-size: 2rem;
            color: #667eea;
            margin-right: 1.5rem;
            min-width: 40px; /* Ensure icons align well */
            text-align: center;
        }
        .value-text h4 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }
        .value-text p {
            color: var(--text-secondary);
            font-size: 1rem;
            margin-bottom: 0;
        }

        .cta-section {
            text-align: center;
            padding: 3rem 0;
            margin-top: 2rem;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-heavy);
        }
        .cta-section h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: var(--text-primary);
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .cta-section p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .cta-btn {
            background: var(--primary-gradient);
            color: var(--text-light);
            padding: 0.8rem 2rem;
            border-radius: 50px; /* Pill shape */
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-light);
            border: none;
        }
        .cta-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-heavy);
            color: var(--text-light);
        }

        /* Footer Styles */
        .footer {
            background: var(--bg-dark-transparent); /* Restored for a distinct footer appearance */
            color: rgba(255, 255, 255, 0.7);
            padding: 2rem 0;
            text-align: center;
            margin-top: auto; /* Restored to help push footer to bottom */
            border-top: 1px solid rgba(255, 255, 255, 0.1); /* Restored for subtle separation */
        }
        .footer p {
            margin: 0;
            font-size: 0.9rem;
        }
        .footer a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
        }
        .footer a:hover {
            color: #fff;
            text-decoration: underline;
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
        @media (max-width: 992px) {
            .about-hero-section h1 { font-size: 2.8rem; }
            .about-hero-section .lead { font-size: 1.15rem; }
            .content-card h2 { font-size: 1.8rem; }
        }
        @media (max-width: 768px) {
            body { padding-top: 70px; }
            .navbar { padding: 0.8rem 1rem; }
            .navbar-brand { font-size: 1.8rem; }
            .about-hero-section { padding: 3rem 0; }
            .about-hero-section h1 { font-size: 2.3rem; }
            .content-card { padding: 2rem 1.5rem; }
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
                        <a class="nav-link dropdown-toggle" href="#" id="reportDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-flag me-2"></i>Report
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="reportDropdown">
                            <li><a class="dropdown-item" href="report_lost.php"><i class="fas fa-exclamation-triangle me-2"></i>Report Lost Item</a></li>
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
                    <li class="nav-item">
                        <a class="nav-link active" href="about.php"><i class="fas fa-info-circle me-2"></i>About</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <span class="nav-link navbar-welcome-message"><i class="fas fa-user me-2"></i>User, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="signup.php"><i class="fas fa-user-plus me-2"></i>Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- About Hero Section -->
    <div class="about-hero-section">
        <div class="container page-container">
            <h1>About FindIt</h1>
            <p class="lead">Reuniting People with Their Valuables, One Click at a Time.</p>
            <p class="about-tagline">We believe that losing something valuable doesn't have to be a permanent loss. FindIt is here to help.</p>
        </div>
    </div>

    <div class="container page-container content-section">

        <!-- What is FindIt? Section -->
        <div class="content-card" style="animation-delay: 0.2s;">
            <h2>What is FindIt?</h2>
            <p>FindIt is a community-driven platform dedicated to helping you find your lost items and report items you've found. Whether it's a misplaced set of keys, a lost pet, or a forgotten backpack, our goal is to connect finders with owners quickly and efficiently.</p>
            <p>We leverage the power of community and technology to create a central hub for lost and found items, making the search process simpler and more effective for everyone involved.</p>
        </div>

        <!-- Our Mission Section -->
        <div class="content-card" style="animation-delay: 0.4s;">
            <h2>Our Mission</h2>
            <p>Our mission is simple: <strong>to minimize the distress of losing valuable items by providing an easy-to-use, reliable, and supportive platform for recovery.</strong> We aim to foster a helpful community where individuals can support each other in reuniting with their lost belongings.</p>
        </div>

        <!-- Why Choose FindIt? Section -->
        <div class="content-card values-section" style="animation-delay: 0.6s;">
            <h2>Why Choose FindIt?</h2>
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="value-item">
                        <div class="value-icon"><i class="fas fa-search-location"></i></div>
                        <div class="value-text">
                            <h4>Easy & Intuitive</h4>
                            <p>Our platform is designed for simplicity. Report lost or found items in minutes with our straightforward process.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="value-item">
                        <div class="value-icon"><i class="fas fa-users"></i></div>
                        <div class="value-text">
                            <h4>Community Powered</h4>
                            <p>Join a growing community of helpful individuals actively looking out for one another's lost property.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="value-item">
                        <div class="value-icon"><i class="fas fa-bell"></i></div>
                        <div class="value-text">
                            <h4>Instant Notifications</h4>
                            <p>Receive timely alerts when an item matching your description is reported or when there's an update on your case.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="value-item">
                        <div class="value-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="value-text">
                            <h4>Secure & Private</h4>
                            <p>We prioritize your privacy. Share only necessary details and communicate securely through our platform.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div> <!-- /page-container -->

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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script for notification count (if needed on this page, otherwise can be removed)
        function fetchNotificationCount() {
            fetch('get_notification_count.php')
                .then(response => response.json())
                .then(data => {
                    const countElement = document.getElementById('notification-count');
                    if (data.unread_count > 0) {
                        countElement.textContent = data.unread_count;
                        countElement.style.display = 'inline-block';
                    } else {
                        countElement.style.display = 'none';
                    }
                })
                .catch(error => console.error('Error fetching notification count:', error));
        }

        <?php if (isset($_SESSION['user_id'])): ?>
        fetchNotificationCount();
        // Optionally, set an interval to refresh the count periodically
        // setInterval(fetchNotificationCount, 60000); // every 60 seconds
        <?php endif; ?>

        // Add scroll animations to content cards
        const animatedElements = document.querySelectorAll('.content-card, .cta-section, .value-item');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.animationPlayState = 'running';
                    // Optionally unobserve after animation
                    // observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1 // Trigger when 10% of the element is visible
        });

        animatedElements.forEach(el => {
            observer.observe(el);
        });

    </script>
</body>
</html> 