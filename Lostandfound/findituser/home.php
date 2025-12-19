<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindIt - Lost and Found System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts & Font Awesome -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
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
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-top: 0;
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
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
            animation: float 15s ease-in-out infinite;
        }

        /* Enhanced Navigation */
        .navbar {
            background: rgba(45, 55, 72, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: none;
            padding: 1rem 0;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: absolute;
            width: 100%;
            z-index: 1000;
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
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary-gradient);
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            transform: translateX(-50%);
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #fff !important;
            transform: translateY(-2px) scale(1.05);
        }

        .navbar-welcome-message {
            font-size: 0.85rem !important;
            display: flex;
            align-items: center;
        }

        /* Hero Section */
        .hero-section {
            background: var(--primary-gradient);
            padding: 0 0 5rem;
            padding-top: 100px;
            position: relative;
            overflow: hidden;
            text-align: center;
            margin-top: 0;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.07'%3E%3Cpath d='M40 0L50 10L40 20L30 10zM0 40L10 50L20 40L10 30zM80 40L70 50L60 40L70 30zM40 80L50 70L40 60L30 70z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            animation: patternMove 20s linear infinite;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 4rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: heroFadeInUp 1.2s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
            opacity: 0;
            transform: translateY(50px);
        }

        .hero-subtitle {
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
            margin-bottom: 3rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            animation: heroFadeInUp 1.2s cubic-bezier(0.25, 0.46, 0.45, 0.94) 0.3s forwards;
            opacity: 0;
            transform: translateY(50px);
        }
        
        .hero-section .btn-cta {
            animation: heroFadeInUp 1.2s cubic-bezier(0.25, 0.46, 0.45, 0.94) 0.6s forwards;
            opacity: 0;
            transform: translateY(50px);
        }

        .hero-section .btn-secondary-action {
            animation: heroFadeInUp 1.2s cubic-bezier(0.25, 0.46, 0.45, 0.94) 0.8s forwards;
            opacity: 0;
            transform: translateY(50px);
        }

        /* Enhanced Buttons */
        .btn-action, .btn-cta {
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            padding: 14px 28px;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: relative;
            overflow: hidden;
            margin: 5px;
            box-shadow: var(--shadow-light);
        }

        .btn-action::before, .btn-cta::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .btn-action:hover::before, .btn-cta:hover::before {
            left: 100%;
        }

        .btn-action:hover, .btn-cta:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-secondary-action {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            color: white;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .btn-secondary-action:hover {
             background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px) scale(1.05);
        }

        /* Feature Cards Section */
        .features-section {
            padding: 4rem 0;
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease-out;
        }
        .section-subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 3rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: var(--border-radius);
            padding: 2.5rem 2rem;
            margin-bottom: 2rem;
            text-align: center;
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: var(--shadow-light);
            animation: slideInUp 0.8s ease-out forwards;
            opacity: 0;
            transform: translateY(50px);
            display: flex;
            flex-direction: column;
        }
        
        .feature-card:hover {
            transform: translateY(-15px) scale(1.05) rotateY(5deg);
            box-shadow: var(--shadow-heavy);
        }

        .feature-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            display: inline-block;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: bounce 2s ease-in-out infinite;
        }

        .feature-card h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-primary);
            transition: color 0.3s ease;
        }

        .feature-card:hover h3 {
            color: #667eea;
        }

        .feature-card p {
            color: var(--text-secondary);
            font-size: 1rem;
            line-height: 1.7;
            margin-bottom: 1.5rem;
            transition: color 0.3s ease;
        }

        .feature-card:hover p {
            color: var(--text-primary);
        }

        .feature-card .btn-action {
            margin-top: auto;
        }

        /* Stats Section */
        .stats-section {
            background: var(--dark-gradient);
            color: white;
            padding: 4rem 0;
            border-radius: var(--border-radius);
            margin: 3rem 0;
            box-shadow: var(--shadow-heavy);
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        .stat-item {
            text-align: center;
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out;
            position: relative;
            z-index: 2;
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 0.8rem;
            opacity: 0.8;
            animation: float 3s ease-in-out infinite;
        }
        .stat-number {
            font-size: 3rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            line-height: 1.1;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: glow 2s ease-in-out infinite alternate;
        }
        .stat-label {
            font-size: 1.1rem;
            font-family: 'Inter', sans-serif;
            opacity: 0.9;
        }

        /* Testimonial Section */
        .testimonial-section {
            padding: 4rem 0;
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--border-radius);
            margin-bottom: 3rem;
            border: 1px solid var(--glass-border);
             backdrop-filter: blur(5px);
        }
        .testimonial-card {
            background: rgba(255, 255, 255, 0.7);
             backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-light);
            border: 1px solid rgba(255,255,255,0.2);
            animation: slideInUp 0.8s ease-out forwards;
            display: flex;
            flex-direction: column;
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: translateY(50px);
        }
        .testimonial-card:hover {
            transform: translateY(-10px) scale(1.03) rotateX(5deg);
            box-shadow: var(--shadow-heavy);
        }
        .testimonial-card i.fa-quote-left {
            font-size: 1.8rem;
            color: #667eea;
            margin-bottom: 1rem;
            display: block;
            animation: pulse 2s ease-in-out infinite;
        }
        .testimonial-text {
            font-style: italic;
            color: var(--text-primary);
            font-size: 1.1rem;
            line-height: 1.7;
            margin-bottom: 1rem;
        }
        .testimonial-author {
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 1rem;
            text-align: right;
            margin-top: auto;
        }
        .testimonial-author::before{
            content: "— ";
        }

        /* Footer */
        footer {
            background: rgba(45, 55, 72, 0.9);
            backdrop-filter: blur(10px);
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2rem 0;
            text-align: center;
            font-size: 0.95rem;
            animation: slideUp 0.8s ease-out;
        }
        footer p {
            margin-bottom: 0.5rem;
        }
        footer a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        footer a:hover {
            color: white;
            text-decoration: underline;
            transform: scale(1.05);
        }

        /* New Animations (from demo.php) */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes heroFadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInUp {
             to {
                opacity: 1;
                transform: translateY(0);
            }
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

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) translateX(0px);
            }
            25% {
                transform: translateY(-10px) translateX(5px);
            }
            50% {
                transform: translateY(0px) translateX(10px);
            }
            75% {
                transform: translateY(10px) translateX(5px);
            }
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes glow {
            from {
                text-shadow: 0 0 10px rgba(102, 126, 234, 0.5);
            }
            to {
                text-shadow: 0 0 20px rgba(102, 126, 234, 0.8);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.8;
                transform: scale(1.05);
            }
        }
        
        @keyframes patternMove {
            0% {
                background-position: 0 0;
            }
            100% {
                background-position: 80px 80px;
            }
        }
        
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

        /* Responsive Design */
        @media (max-width: 992px) {
            .hero-title { font-size: 3rem; }
            .hero-subtitle { font-size: 1.3rem; }
            .section-title { font-size: 2.2rem; }
        }
        @media (max-width: 768px) {
            body { padding-top: 70px; }
            .navbar { padding: 0.8rem 1rem; }
            .navbar-brand { font-size: 1.8rem; }
            .hero-title { font-size: 2.5rem; }
            .hero-subtitle { font-size: 1.1rem; padding: 0 1rem; }
            .section-title { font-size: 2rem; }
            .section-subtitle { padding: 0 1rem; }
            .feature-card { padding: 2rem 1.5rem; }
            .stat-number { font-size: 2.5rem; }
            .stat-label { font-size: 1rem; }
            .testimonial-card { padding: 1.5rem; }
        }
         @media (max-width: 576px) {
            .hero-title { font-size: 2rem; }
            .btn-action, .btn-cta { padding: 12px 20px; font-size: 0.9rem; }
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
                        <a class="nav-link active" href="home.php"><i class="fas fa-home me-2"></i>Home</a>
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
                        <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-2"></i>About</a>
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
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section mt-0">
        <div class="container hero-content">
            <h1 class="hero-title">Lost & Found, Simplified.</h1>
            <p class="hero-subtitle">Your central hub for reporting lost items and reuniting found ones with their owners. Quick, easy, and community-driven.</p>
            <a href="browse.php" class="btn btn-cta mb-3"><i class="fas fa-search me-2"></i>Explore Lost & Found</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="signup.php" class="btn btn-action btn-secondary-action mb-3 ms-2"><i class="fas fa-user-plus me-2"></i>Join Now</a>
            <?php endif; ?>
        </div>
    </section>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="container mt-3">
            <div class="alert alert-success" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <h2 class="section-title">Why Choose FindIt?</h2>
            <p class="section-subtitle">We provide a seamless experience for finding what's lost and reporting what's found, backed by a supportive community.</p>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card h-100" style="animation-delay: 0.1s;">
                        <div class="feature-icon"><i class="fas fa-bullseye"></i></div>
                        <h3>Easy Reporting</h3>
                        <p>Quickly report lost or found items with our intuitive forms and image uploads.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="report_lost.php" class="btn btn-action"><i class="fas fa-exclamation-triangle me-1"></i>Report Lost</a>
                        <?php else: ?>
                            <a href="login.php?msg=login_required_report" class="btn btn-action"><i class="fas fa-exclamation-triangle me-1"></i>Report Lost</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card h-100" style="animation-delay: 0.2s;">
                        <div class="feature-icon"><i class="fas fa-search-location"></i></div>
                        <h3>Smart Matching</h3>
                        <p>Our system helps connect lost items with found reports based on detailed descriptions.</p>
                         <a href="browse.php" class="btn btn-action"><i class="fas fa-search me-1"></i>Browse Items</a>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card h-100" style="animation-delay: 0.3s;">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <h3>Secure & Private</h3>
                        <p>Communicate safely through our messaging system without sharing personal contact details initially.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="messages.php" class="btn btn-action"><i class="fas fa-envelope me-1"></i>My Messages</a>
                        <?php else: ?>
                            <a href="signup.php" class="btn btn-action"><i class="fas fa-user-plus me-1"></i>Sign Up</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
        <h2 class="section-title" style="color: white; animation-delay: 0s;">Our Community Impact</h2>
         <p class="section-subtitle" style="color: rgba(255,255,255,0.8); animation-delay: 0.1s;">Join a growing network of helpful individuals.</p>
            <div class="row justify-content-center">
                <div class="col-lg-3 col-md-6 stat-item" style="animation-delay: 0.2s;">
                    <div class="stat-icon"><i class="fas fa-hands-helping"></i></div>
                    <div class="stat-number">1247+</div>
                    <div class="stat-label">Items Reunited</div>
                </div>
                <div class="col-lg-3 col-md-6 stat-item" style="animation-delay: 0.3s;">
                    <div class="stat-icon"><i class="fas fa-smile-beam"></i></div>
                    <div class="stat-number">523+</div>
                    <div class="stat-label">Happy Users</div>
                </div>
                <div class="col-lg-3 col-md-6 stat-item" style="animation-delay: 0.4s;">
                     <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-number">89%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
                <div class="col-lg-3 col-md-6 stat-item" style="animation-delay: 0.5s;">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-number">24hr</div>
                    <div class="stat-label">Avg. Response</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonial Section -->
    <section class="testimonial-section">
        <div class="container">
            <h2 class="section-title" style="animation-delay: 0s;">What Our Users Say</h2>
            <p class="section-subtitle" style="animation-delay: 0.1s;">Real stories from people we've helped.</p>
            <div class="row">
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="testimonial-card h-100" style="animation-delay: 0.2s;">
                        <i class="fas fa-quote-left"></i>
                        <p class="testimonial-text">“This platform restored my faith in humanity. I reported my lost student ID and someone returned it in the same day.”</p>
                        <p class="testimonial-author">Prabin Acharya</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="testimonial-card h-100" style="animation-delay: 0.3s;">
                        <i class="fas fa-quote-left"></i>
                        <p class="testimonial-text">“FindIt is incredible. I accidentally left my phone in the cafeteria, and someone reported it... So easy and trustworthy!”</p>
                        <p class="testimonial-author">Suman Dhungel</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-4">
                     <div class="testimonial-card h-100" style="animation-delay: 0.4s;">
                        <i class="fas fa-quote-left"></i>
                        <p class="testimonial-text">“I lost a ring I had bought for my girlfriend. Thanks to FindIt, I was able to get it back! Highly recommend.”</p>
                        <p class="testimonial-author">Nischit Bhattrai</p>
                    </div>
                </div>
                 <div class="col-md-6 col-lg-4 mb-4 d-lg-none">
                    <div class="testimonial-card h-100" style="animation-delay: 0.5s;">
                        <i class="fas fa-quote-left"></i>
                        <p class="testimonial-text">“I posted about a found watch, and within hours the owner contacted me. This platform makes honesty easy.”</p>
                        <p class="testimonial-author">Prabin Rai</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    

    <!-- Bootstrap Icons (already included, but ensure it's up to date if needed) -->
    <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> -->
    <!-- Bootstrap JS and Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animate numbers
            function animateValue(obj, start, end, duration) {
                let startTimestamp = null;
                const step = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    obj.innerHTML = Math.floor(progress * (end - start) + start);
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
            } else {
                         obj.innerHTML = end; // Ensure it ends exactly at the target
                    }
                };
                window.requestAnimationFrame(step);
            }

            const animatedElements = document.querySelectorAll('.hero-title, .hero-subtitle, .hero-section .btn-cta, .hero-section .btn-secondary-action, .features-section .section-title, .features-section .section-subtitle, .feature-card, .stats-section .section-title, .stat-item, .testimonial-section .section-title, .testimonial-card, footer');

        const observerOptions = {
            threshold: 0.1, // Trigger when 10% of the element is visible
                rootMargin: '0px 0px -50px 0px' // Start animation a bit before it's fully in view
        };

        const observer = new IntersectionObserver((entries, observerInstance) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                        // Apply animation based on element type or pre-defined animation classes
                        if (entry.target.classList.contains('stat-number')) {
                            const targetValue = parseInt(entry.target.dataset.target);
                            animateValue(entry.target, 0, targetValue, 2000);
                } else {
                            // General fade/slide in (can be controlled by CSS classes added here or existing ones)
                           // For elements that already have animation classes in CSS like 'slideInUp', 'fadeInUp'
                           // we just need to ensure they are visible.
                           // If CSS animations are set to 'forwards', they'll stay in their final state.
                           // If specific JavaScript-triggered animation is needed beyond initial CSS load:
                           // entry.target.style.opacity = '1';
                           // entry.target.style.transform = 'translateY(0)';
                        }
                        observerInstance.unobserve(entry.target); // Stop observing after animation
                }
            });
        }, observerOptions);

        animatedElements.forEach(el => {
            observer.observe(el);
        });

            // Apply staggered delays for elements that should animate in sequence, e.g., nav links or feature cards
            // This is already handled by inline style animation-delay in HTML for nav links and feature cards.
            // If more complex JS-based staggering is needed:
            // document.querySelectorAll('.some-sequence-item').forEach((item, index) => {
            //     item.style.transitionDelay = `${index * 0.1}s`;
            // });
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