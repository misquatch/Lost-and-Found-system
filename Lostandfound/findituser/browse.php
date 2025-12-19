<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to browse items.";
    header("Location: login.php");
    exit();
}

require_once 'findit_db.php';

// Fetch lost items
$lost_query = "SELECT l.lost_item_id AS item_id, 'lost' AS item_type, l.description, l.distinguishing_features, l.date_lost AS date_event, l.time_lost AS time_event, l.location_lost AS location_event, NULL AS current_location, l.contact_preference, l.image_urls, l.created_at, c.category_name, u.user_name, u.email, u.phone_number, u.user_id AS user_id, s.applies_to
FROM lost_item l
INNER JOIN category c ON l.category_id = c.category_id
INNER JOIN USER u ON l.user_id = u.user_id
INNER JOIN item_status s ON l.status_id = s.status_id";
$lost_result = $conn->query($lost_query);
$lost_items = $lost_result ? $lost_result->fetch_all(MYSQLI_ASSOC) : [];

// Fetch found items
$found_query = "SELECT f.found_item_id AS item_id, 'found' AS item_type, f.description, NULL AS distinguishing_features, f.date_found AS date_event, f.time_found AS time_event, f.location_found AS location_event, f.current_location, f.contact_preference, f.image_urls, f.created_at, c.category_name, u.user_name, u.email, u.phone_number, u.user_id AS user_id, s.applies_to
FROM found_item f
INNER JOIN category c ON f.category_id = c.category_id
INNER JOIN USER u ON f.user_id = u.user_id
INNER JOIN item_status s ON f.status_id = s.status_id";
$found_result = $conn->query($found_query);
$found_items = $found_result ? $found_result->fetch_all(MYSQLI_ASSOC) : [];

// Merge and sort all items by created_at DESC
$all_items = array_merge($lost_items, $found_items);
// Sort by created_at DESC
usort($all_items, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Items - FindIt</title>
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
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-top: 80px;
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

        /* Hero Section */
        .hero-section {
            background: var(--primary-gradient);
            padding: 4rem 0 3rem;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='4'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            text-align: center;
            margin-bottom: 1rem;
            text-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 1s ease-out;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            color: rgba(255, 255, 255, 0.9);
            text-align: center;
            font-weight: 400;
            animation: fadeInUp 1s ease-out 0.2s both;
        }

        /* Search and Filter Bar */
        .search-filter-bar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin: -2rem auto 3rem;
            max-width: 900px;
            box-shadow: var(--shadow-heavy);
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            z-index: 10;
        }

        .search-input {
            border: 2px solid transparent;
            border-radius: 15px;
            padding: 12px 20px;
            font-size: 1rem;
            background: rgba(248, 250, 252, 0.8);
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        /* Enhanced Item Cards */
        .item-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            padding: 0;
            margin-bottom: 2rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            height: 750px;
            min-height: 750px;
            display: flex;
            flex-direction: column;
        }
        @media (max-width: 992px) {
            .item-card {
                height: 600px;
                min-height: 600px;
            }
        }
        @media (max-width: 768px) {
            .item-card {
                height: auto;
                min-height: 450px;
            }
        }

        .item-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s;
        }

        .item-card:hover::before {
            left: 100%;
        }

        .item-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: var(--shadow-heavy);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .item-image-container {
            position: relative;
            overflow: hidden;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            height: 280px;
            margin-bottom: 1.5rem;
        }

        .item-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .item-card:hover .item-image {
            transform: scale(1.1);
        }

        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 16px;
            border-radius: 25px;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite;
        }

        .status-lost {
            background: var(--secondary-gradient);
            box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);
        }

        .status-found {
            background: var(--success-gradient);
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
        }

        .card-body {
            padding: 2rem;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        .card-action-row {
            margin-top: auto;
            display: flex;
            gap: 10px;
            justify-content: flex-start;
        }

        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-text {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 1.5rem;
            flex: 1 1 auto;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .info-icon {
            width: 20px;
            margin-right: 10px;
            color: #667eea;
        }

        .info-label {
            font-weight: 600;
            color: var(--text-primary);
        }

        .info-value {
            color: var(--text-secondary);
            margin-left: 5px;
        }

        /* Enhanced Buttons */
        .btn-action {
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            padding: 12px 24px;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin: 5px;
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-action:hover::before {
            left: 100%;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-claim {
            background: var(--warning-gradient);
        }

        .btn-claim:hover {
            box-shadow: 0 10px 25px rgba(250, 112, 154, 0.4);
        }

        /* Image Gallery */
        .image-gallery {
            display: flex;
            gap: 8px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .gallery-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .gallery-image:hover {
            transform: scale(1.1);
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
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

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .fade-in-card {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        /* Success Alert */
        .alert-success {
            background: var(--success-gradient);
            border: none;
            border-radius: var(--border-radius);
            color: white;
            font-weight: 500;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-light);
        }

        /* Loading State */
        .loading-shimmer {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% {
                background-position: -200% 0;
            }
            100% {
                background-position: 200% 0;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .search-filter-bar {
                margin: -1rem 1rem 2rem;
                padding: 1.5rem;
            }
            
            .item-image-container {
                height: 200px;
            }
            
            .card-body {
                padding: 1.5rem;
            }
            
            .card {
                min-height: 400px;
            }
        }

        /* No items state */
        .no-items-container {
            text-align: center;
            padding: 4rem 2rem;
        }

        .no-items-icon {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 1rem;
        }

        .no-items-title {
            font-size: 1.5rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .no-items-text {
            color: var(--text-secondary);
            font-size: 1.1rem;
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
                        <a class="nav-link active" href="browse.php"><i class="fas fa-search me-2"></i>Browse Items</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="messages.php"><i class="fas fa-envelope me-2"></i>Messages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notification.php"><i class="fas fa-bell me-2"></i>Notifications <span class="badge bg-danger" id="notification-count"></span></a>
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

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container hero-content">
            <h1 class="hero-title">Discover Lost & Found Items</h1>
            <p class="hero-subtitle">Reconnecting people with their belongings through our community platform</p>
        </div>
    </section>

    <!-- Search and Filter Bar -->
    <div class="container">
        <div class="search-filter-bar">
            <div class="row">
                <div class="col-md-8">
                    <input type="text" class="form-control search-input" id="searchInput" placeholder="Search for items, categories, or locations...">
                </div>
                <div class="col-md-4">
                    <select class="form-control search-input" id="filterType">
                        <option value="">All Items</option>
                        <option value="lost">Lost Items</option>
                        <option value="found">Found Items</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <?php 
    // Display success message
    if (isset($_SESSION['success_message'])):
    ?>
        <div class="container">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php 
    endif; 

    // Display error message
    if (isset($_SESSION['error_message'])):
    ?>
        <div class="container">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php 
    endif; 
    ?>

    <!-- Items Display Section -->
    <div class="container">
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="text-center my-5">
            <a href="my_claims.php" class="btn btn-primary btn-lg shadow-sm">
                <i class="fas fa-clipboard-check me-2"></i>View My Claims
            </a>
        </div>
        <?php endif; ?>
        <div class="row" id="itemsContainer">
            <?php
            if (count($all_items) > 0) {
                foreach ($all_items as $index => $item) {
                    $image_urls = json_decode($item['image_urls'] ?? '[]', true);
                    $placeholder = 'https://via.placeholder.com/400x280/667eea/ffffff?text=No+Image';
                    $main_image = !empty($image_urls) ? $image_urls[0] : $placeholder;
                    $status_class = $item['item_type'] === 'lost' ? 'status-lost' : 'status-found';
                    $badge_label = ucfirst($item['item_type']);
                    $animation_delay = ($index % 6) * 0.1;
                    
                    echo '<div class="col-lg-4 col-md-6 mb-4 item-wrapper" data-type="' . $item['item_type'] . '" data-category="' . strtolower($item['category_name']) . '" data-description="' . strtolower($item['description']) . '" data-location="' . strtolower($item['location_event']) . '">
                        <div class="card item-card fade-in-card" style="animation-delay: ' . $animation_delay . 's">
                            <div class="item-image-container">
                                <img src="' . htmlspecialchars($main_image) . '" class="item-image" alt="Item Image" onerror="this.onerror=null;this.src=\'' . $placeholder . '\';">
                                <span class="status-badge ' . $status_class . '">
                                    <i class="fas fa-' . ($item['item_type'] === 'lost' ? 'exclamation-triangle' : 'check-circle') . ' me-1"></i>
                                    ' . $badge_label . '
                                </span>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title">' . htmlspecialchars($item['category_name']) . '</h5>
                                
                                <div class="info-item">
                                    <i class="fas fa-align-left info-icon"></i>
                                    <span class="info-label">Description:</span>
                                    <span class="info-value">' . htmlspecialchars($item['description']) . '</span>
                                </div>';
                    
                    if ($item['item_type'] === 'lost' && !empty($item['distinguishing_features'])) {
                        echo '<div class="info-item">
                                <i class="fas fa-star info-icon"></i>
                                <span class="info-label">Features:</span>
                                <span class="info-value">' . htmlspecialchars($item['distinguishing_features']) . '</span>
                            </div>';
                    }
                    
                    echo '<div class="info-item">
                            <i class="fas fa-map-marker-alt info-icon"></i>
                            <span class="info-label">Location ' . ($item['item_type'] === 'lost' ? 'Lost' : 'Found') . ':</span>
                            <span class="info-value">' . htmlspecialchars($item['location_event']) . '</span>
                        </div>
                        
                        <div class="info-item">
                            <i class="fas fa-calendar info-icon"></i>
                            <span class="info-label">Date:</span>
                            <span class="info-value">' . htmlspecialchars($item['date_event']) . '</span>
                        </div>
                        
                        <div class="info-item">
                            <i class="fas fa-clock info-icon"></i>
                            <span class="info-label">Time:</span>
                            <span class="info-value">' . htmlspecialchars($item['time_event'] ?? 'Not specified') . '</span>
                        </div>';
                    
                    if ($item['item_type'] === 'found') {
                        echo '<div class="info-item">
                                <i class="fas fa-location-arrow info-icon"></i>
                                <span class="info-label">Current Location:</span>
                                <span class="info-value">' . htmlspecialchars($item['current_location']) . '</span>
                            </div>';
                    }
                    
                    echo '<div class="info-item">
                            <i class="fas fa-envelope info-icon"></i>
                            <span class="info-label">Contact:</span>
                            <span class="info-value">' . htmlspecialchars($item['contact_preference']) . '</span>
                        </div>
                        
                        <div class="info-item">
                            <i class="fas fa-user info-icon"></i>
                            <span class="info-label">Reported by:</span>
                            <span class="info-value">' . htmlspecialchars($item['user_name']) . '</span>
                        </div>';
                    
                    // Display additional images if any
                    if (count($image_urls) > 1) {
                        echo '<div class="image-gallery">';
                        foreach (array_slice($image_urls, 1) as $image) {
                            echo '<img src="' . htmlspecialchars($image) . '" class="gallery-image" alt="Additional Image">';
                        }
                        echo '</div>';
                    }
                    
                    // Action buttons
                    echo '<div class="mt-3 d-flex justify-content-start align-items-center flex-wrap">';
                    if (isset($_SESSION['user_id'])) {
                        // Check if the logged-in user is the owner of the item
                        if ($_SESSION['user_id'] == $item['user_id']) {
                            echo '<form method="POST" action="delete_item.php" class="me-2 mb-2" onsubmit="return confirm(\'Are you sure you want to delete this item?\');">
                                    <input type="hidden" name="item_id" value="' . $item['item_id'] . '">
                                    <input type="hidden" name="item_type" value="' . $item['item_type'] . '">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                  </form>';
                        } else {
                            // If not the owner, show claim/report buttons
                        if ($item['item_type'] === 'lost') {
                                echo '<a href="claim_lost.php?lost_item_id=' . $item['item_id'] . '" class="btn btn-action btn-claim me-2 mb-2">
                                    <i class="fas fa-bell me-2"></i>Report to Owner
                                  </a>';
                        } elseif ($item['item_type'] === 'found') {
                                echo '<a href="claim_found.php?found_item_id=' . $item['item_id'] . '" class="btn btn-action btn-claim me-2 mb-2">
                                    <i class="fas fa-hand-holding me-2"></i>Claim Item
                                  </a>';
                        }
                        }
                    } else {
                        // If user is not logged in, show generic claim/report buttons (or nothing, or login prompt)
                        // For now, keeping the original logic for non-logged-in users if any existed, or they won't see action buttons.
                        // Based on current structure, non-logged in users won't see claim buttons from the original code if the outer if (isset($_SESSION['user_id'])) was the only condition.
                        // Let's assume for now, if not logged in, no action buttons are shown directly here.
                        // To show a login prompt, you might add: echo '<a href="login.php" class="btn btn-outline-primary btn-sm">Login to act</a>';
                    }
                    echo '</div></div></div></div>';
                }
            } else {
                echo '<div class="col-12">
                    <div class="no-items-container">
                        <i class="fas fa-search no-items-icon"></i>
                        <h3 class="no-items-title">No items found</h3>
                        <p class="no-items-text">Try adjusting your search criteria or check back later for new items.</p>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced image gallery functionality
        document.querySelectorAll('.gallery-image').forEach(img => {
            img.addEventListener('click', function() {
                const mainImage = this.closest('.card').querySelector('.item-image');
                const tempSrc = mainImage.src;
                mainImage.src = this.src;
                this.src = tempSrc;
                
                // Add a subtle animation
                mainImage.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    mainImage.style.transform = 'scale(1)';
                }, 200);
            });
        });

        // Search and filter functionality
        const searchInput = document.getElementById('searchInput');
        const filterType = document.getElementById('filterType');
        const itemsContainer = document.getElementById('itemsContainer');
        const itemWrappers = document.querySelectorAll('.item-wrapper');

        function filterItems() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedType = filterType.value;

            itemWrappers.forEach(wrapper => {
                const type = wrapper.dataset.type;
                const category = wrapper.dataset.category;
                const description = wrapper.dataset.description;
                const location = wrapper.dataset.location;

                const matchesSearch = !searchTerm || 
                    category.includes(searchTerm) || 
                    description.includes(searchTerm) || 
                    location.includes(searchTerm);
                
                const matchesType = !selectedType || type === selectedType;

                if (matchesSearch && matchesType) {
                    wrapper.style.display = 'block';
                    wrapper.querySelector('.item-card').style.animation = 'fadeInUp 0.6s ease-out';
                } else {
                    wrapper.style.display = 'none';
                }
            });

            // Show "no results" message if no items are visible
            const visibleItems = Array.from(itemWrappers).filter(wrapper => wrapper.style.display !== 'none');
            const existingNoResults = document.querySelector('.no-results-message');
            
            if (visibleItems.length === 0 && !existingNoResults) {
                const noResultsHTML = `
                    <div class="col-12 no-results-message">
                        <div class="no-items-container">
                            <i class="fas fa-search no-items-icon"></i>
                            <h3 class="no-items-title">No matching items found</h3>
                            <p class="no-items-text">Try adjusting your search criteria or filters.</p>
                        </div>
                    </div>
                `;
                itemsContainer.insertAdjacentHTML('beforeend', noResultsHTML);
            } else if (visibleItems.length > 0 && existingNoResults) {
                existingNoResults.remove();
            }
        }

        // Add event listeners with debouncing for search
        let searchTimeout;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterItems, 300);
        });

        filterType.addEventListener('change', filterItems);

        // Smooth scroll animation for cards
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all item cards
        document.querySelectorAll('.fade-in-card').forEach(card => {
            observer.observe(card);
        });

        // Add loading state for images
        document.querySelectorAll('.item-image').forEach(img => {
            img.addEventListener('load', function() {
                this.style.opacity = '1';
            });
            
            img.addEventListener('error', function() {
                this.src = 'https://via.placeholder.com/400x280/667eea/ffffff?text=Image+Not+Found';
                this.style.opacity = '1';
            });
            
            // Set initial opacity to 0 for fade-in effect
            img.style.opacity = '0';
            img.style.transition = 'opacity 0.3s ease';
        });

        // Enhanced navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(45, 55, 72, 0.98)';
                navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                navbar.style.boxShadow = 'none';
            }
        });

        // Add click animation to buttons
        document.querySelectorAll('.btn-action').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Add CSS for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            .btn-action {
                position: relative;
                overflow: hidden;
            }
            
            .ripple {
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
            
            .item-card {
                transform: translateY(20px);
                opacity: 0;
                transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            }
            
            .item-card.visible {
                transform: translateY(0);
                opacity: 1;
            }
        `;
        document.head.appendChild(style);

        // Initialize card visibility
        setTimeout(() => {
            document.querySelectorAll('.fade-in-card').forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('visible');
                }, index * 100);
            });
        }, 100);

        // Add parallax effect to hero section
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const heroSection = document.querySelector('.hero-section');
            if (heroSection) {
                heroSection.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });

        // Add smooth scrolling for internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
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
                            Dillibazar, Kathmandu, Nepal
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