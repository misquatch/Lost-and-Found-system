<?php
session_start();
require_once 'findit_db.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please log in to view user details.";
    header("Location: login.php");
    exit();
}

// Check if user_id is provided in the URL
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    $_SESSION['error_message'] = "Invalid user ID.";
    header("Location: messages.php");
    exit();
}

$contact_user_id = (int)$_GET['user_id'];
$current_user_id = $_SESSION['user_id'];

// Prevent users from looking up their own profile via this page
if ($contact_user_id === $current_user_id) {
    // Redirect to a profile page or dashboard instead
    header("Location: profile.php"); // Assuming a profile.php exists
    exit();
}

try {
    // Fetch the contact person's details from the USER table
    $query = "SELECT user_name, email, phone_number, address, created_at FROM USER WHERE user_id = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $contact_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("User not found.");
    }
    
    $contact_user = $result->fetch_assoc();
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
    header("Location: messages.php");
    exit();
}

$pageTitle = "User Contact Information";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - FindIt</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts & Font Awesome -->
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

        /* Navigation */
        .navbar {
            background: rgba(45, 55, 72, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: none;
            padding: 1rem 0;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: fixed;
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
            width: 50%;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #fff !important;
        }

        .dropdown-menu {
            background: rgba(255, 255, 255, 0.98);
            border: none;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            padding: 10px 0;
            margin-top: 10px;
        }

        .dropdown-item {
            padding: 8px 20px;
            color: var(--text-primary);
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            padding-left: 25px;
        }

        .dropdown-divider {
            border-top: 1px solid #eee;
            margin: 8px 0;
        }

        .navbar-welcome-message {
            color: rgba(255, 255, 255, 0.7) !important;
            font-size: 0.9rem;
            font-weight: 500;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-20px) rotate(2deg); }
            50% { transform: translateY(0) rotate(0deg); }
            75% { transform: translateY(-10px) rotate(-2deg); }
        }

        /* Message box specific styles */
        .contact-card .card-header {
            background: linear-gradient(45deg, #0d6efd, #0dcaf0);
            color: white;
            padding: 2rem 1rem;
            border-bottom: none;
        }
        .contact-card .card-title-section {
            color: #0d6efd;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .list-group-item {
            border-left: none;
            border-right: none;
            padding: 1rem 0;
        }
        .list-group-item:first-child {
            border-top: none;
        }
        .list-group-item:last-child {
            border-bottom: none;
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
                        <a class="nav-link active" href="messages.php"><i class="fas fa-envelope me-2"></i>Messages</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <span class="nav-link navbar-welcome-message"><i class="fas fa-user me-2"></i>Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php"><i class="fas fa-user-plus me-2"></i>Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container" style="padding-top: 100px;">

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="d-flex justify-content-end mb-3">
                <a href="messages.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Messages
                </a>
            </div>
            
            <div class="card contact-card shadow">
                <div class="card-header text-center">
                    <h3 class="mb-0"><?php echo htmlspecialchars($contact_user['user_name']); ?></h3>
                    <p class="text-muted mb-0">Member since <?php echo date('F Y', strtotime($contact_user['created_at'])); ?></p>
                </div>
                <div class="card-body p-4">
                    <h5 class="card-title-section">Contact Details</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-envelope fa-fw me-3 text-primary"></i>
                        <div>
                                <small class="text-muted">Email</small>
                                <p class="mb-0">
                                    <a href="mailto:<?php echo htmlspecialchars($contact_user['email']); ?>"><?php echo htmlspecialchars($contact_user['email']); ?></a>
                                </p>
                            </div>
                        </li>
                        
                        <?php if (!empty($contact_user['phone_number'])): ?>
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-phone fa-fw me-3 text-primary"></i>
                            <div>
                                <small class="text-muted">Phone Number</small>
                                <p class="mb-0">
                                    <a href="tel:<?php echo htmlspecialchars($contact_user['phone_number']); ?>"><?php echo htmlspecialchars($contact_user['phone_number']); ?></a>
                                </p>
                        </div>
                        </li>
                                            <?php endif; ?>
                                            
                        <?php if (!empty($contact_user['address'])): ?>
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-map-marker-alt fa-fw me-3 text-primary"></i>
                            <div>
                                <small class="text-muted">Address</small>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($contact_user['address'])); ?></p>
                            </div>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
body {
    background-color: #f4f7f6;
}
.contact-card {
    border-radius: 15px;
    border: none;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.contact-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important;
}
.contact-card .card-header {
    background: linear-gradient(45deg, #0d6efd, #0dcaf0);
    color: white;
    padding: 2rem 1rem;
    border-bottom: none;
}
.card-title-section {
    font-weight: 600;
    color: #333;
    padding-bottom: 0.5rem;
    margin-bottom: 1rem;
    border-bottom: 2px solid #eee;
}
.list-group-item {
    border-color: #f0f0f0 !important;
    padding: 1.25rem 0;
}
.list-group-item i {
    font-size: 1.5rem;
}
.list-group-item p {
    font-weight: 500;
}
.list-group-item a {
    text-decoration: none;
    color: #212529;
    transition: color 0.2s ease;
}
.list-group-item a:hover {
    color: #0d6efd;
}
</style>

    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(26, 32, 44, 0.98)';
                navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(45, 55, 72, 0.95)';
                navbar.style.boxShadow = 'none';
            }
        });
    </script>
</body>
</html>
