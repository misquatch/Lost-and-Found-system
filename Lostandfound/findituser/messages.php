<?php
session_start();
require_once 'findit_db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to view messages.";
    header("Location: login.php");
    exit();
}

$pageTitle = "My Messages - FindIt";

// Get current user's information
$current_user_id = $_SESSION['user_id'];
$messages = [];
$error = null;

try {
    // Query to fetch messages with user details and claim status
    $query = "SELECT m.*, 
                     u1.user_name as sender_name, 
                     u2.user_name as receiver_name, 
                     lc.status as lost_claim_status, 
                     fc.status as found_claim_status 
              FROM messages m
              JOIN USER u1 ON m.sender_id = u1.user_id
              JOIN USER u2 ON m.receiver_id = u2.user_id
              LEFT JOIN lost_claim lc ON m.lost_claim_id = lc.claim_id 
              LEFT JOIN found_claim fc ON m.found_claim_id = fc.claim_id 
              WHERE m.sender_id = ? OR m.receiver_id = ?
              ORDER BY m.created_at DESC";
              
    $stmt = $conn->prepare($query);
    $user_id = $_SESSION['user_id'];
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching messages: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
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
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            25% {
                transform: translateY(-20px) rotate(2deg);
            }
            50% {
                transform: translateY(0) rotate(0deg);
            }
            75% {
                transform: translateY(-10px) rotate(-2deg);
            }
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
                    <li class="nav-item">
                        <a class="nav-link" href="notification.php"><i class="fas fa-bell me-2"></i>Notifications <span class="badge bg-danger" id="notification-count"></span></a>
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

<div class="container mt-5">
    <h2 class="mb-4">Messages</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php elseif (empty($messages)): ?>
        <div class="alert alert-info">No messages found.</div>
    <?php else: ?>
        <div class="message-list">
                    <?php foreach ($messages as $message): ?>
                <?php
                    // Determine the other user's ID for the message_box link
                    $other_user_id = ($message['sender_id'] == $current_user_id) ? $message['receiver_id'] : $message['sender_id'];
                    $is_sender = $message['sender_id'] == $current_user_id;

                    // Determine if the message is clickable
                    $claim_status = $message['lost_claim_status'] ?? $message['found_claim_status'];
                    $is_rejected = $claim_status === 'rejected';
                    
                    $card_class = 'message-card';
                    $onclick_attr = '';
                    if ($is_rejected) {
                        $card_class .= ' rejected';
                    } else {
                        $onclick_attr = 'onclick="window.location=\'message_box.php?user_id=' . $other_user_id . '\';"';
                    }
                ?>
                <div class="<?php echo $card_class; ?>" <?php echo $onclick_attr; ?>>
                    <div class="card-body">
                        <div class="d-flex w-100 justify-content-between">
                            <div>
                                <h5 class="mb-1">
                                    <?php if ($is_sender): ?>
                                        <i class="fas fa-arrow-right text-primary"></i> To: <?php echo htmlspecialchars($message['receiver_name']); ?>
                                    <?php else: ?>
                                        <i class="fas fa-arrow-left text-success"></i> From: <?php echo htmlspecialchars($message['sender_name']); ?>
                                    <?php endif; ?>
                                </h5>
                                <?php if ($is_rejected): ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php elseif ($claim_status === 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></small>
                        </div>
                        <p class="mb-1 mt-2"><?php echo nl2br(htmlspecialchars($message['message_text'])); ?></p>
                        <small class="text-muted">
                                <?php 
                                if ($message['lost_item_id']) {
                                echo "Related to: Lost Item #" . $message['lost_item_id'];
                                } elseif ($message['found_item_id']) {
                                echo "Related to: Found Item #" . $message['found_item_id'];
                                } elseif ($message['lost_claim_id']) {
                                echo "Related to: Lost Claim #" . $message['lost_claim_id'];
                                } elseif ($message['found_claim_id']) {
                                echo "Related to: Found Claim #" . $message['found_claim_id'];
                                } else {
                                echo "General Conversation";
                            }
                            ?>
                        </small>
                    </div>
                </div>
                    <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.message-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.message-card {
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    transition: all 0.3s ease;
    background-color: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.message-card:not(.rejected) {
    cursor: pointer;
}

.message-card:not(.rejected):hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-color: #0d6efd;
}

.message-card.rejected {
    background-color: #f8f9fa;
    opacity: 0.7;
    border-left: 5px solid #dc3545;
}

.message-card .card-body {
    padding: 1.25rem;
}

.message-card h5 {
    font-weight: 600;
}

.message-card .badge {
    font-size: 0.8rem;
    padding: 0.4em 0.7em;
}

</style>

    </div>
    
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

    <!-- Bootstrap JS and dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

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
