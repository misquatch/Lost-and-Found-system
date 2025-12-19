
<?php
session_start();
require_once 'findit_db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to view notifications.";
    header("Location: login.php");
    exit();
}

// Auto-delete notifications older than 7 days
$deleteOldNotifications = $conn->query("DELETE FROM notification WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    
if ($deleteOldNotifications === false) {
    error_log("Failed to delete old notifications: " . $conn->error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to view notifications.";
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Mark notification as read if requested
if (isset($_GET['mark_as_read']) && is_numeric($_GET['mark_as_read'])) {
    $notificationId = (int)$_GET['mark_as_read'];
    $query = "UPDATE notification SET is_read = 1, read_at = NOW() 
              WHERE notification_id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();
    $stmt->close();
    
    // Redirect to remove the parameter from URL
    header("Location: notification.php");
    exit();
}

// Get user's account creation date
$userQuery = "SELECT created_at FROM USER WHERE user_id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult->fetch_assoc();
$userStmt->close();

// Get all notifications with related user and item information that were created after user's account creation
$query = "SELECT 
            n.*,
            u.user_name as recipient_name,
            COALESCE(liu.user_name, fiu.user_name) as sender_username,
            COALESCE(li.description, fi.description) as item_description,
            COALESCE(li.location_lost, fi.location_found) as item_location,
            COALESCE(li.date_lost, fi.date_found) as item_date,
            n.related_type,
            COALESCE(li.lost_item_id, fi.found_item_id) as item_id,
            n.created_at as notification_date
          FROM notification n 
          JOIN USER u ON n.user_id = u.user_id
          LEFT JOIN lost_item li ON n.related_lost_item_id = li.lost_item_id
          LEFT JOIN found_item fi ON n.related_found_item_id = fi.found_item_id
          LEFT JOIN USER liu ON li.user_id = liu.user_id
          LEFT JOIN USER fiu ON fi.user_id = fiu.user_id
          WHERE n.user_id = ? AND n.created_at >= ?
          ORDER BY n.created_at DESC, n.is_read ASC";

$stmt = $conn->prepare($query);
$accountCreatedDate = $userData['created_at'];
$stmt->bind_param('is', $userId, $accountCreatedDate);
$stmt->execute();
$result = $stmt->get_result();
$allNotifications = [];
if ($result) {
    $allNotifications = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

// Get notification stats for notifications after user's account creation
$statsQuery = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
                related_type, 
                COUNT(*) as count
                FROM notification 
                WHERE created_at >= ?
                GROUP BY related_type";
$statsStmt = $conn->prepare($statsQuery);
$statsStmt->bind_param('s', $accountCreatedDate);
$statsStmt->execute();
$statsResult = $statsStmt->get_result();
$notificationStats = [];
$totalNotifications = 0;
$totalUnread = 0;

if ($statsResult) {
    while ($row = $statsResult->fetch_assoc()) {
        $notificationStats[$row['related_type']] = $row['count'];
        $totalNotifications += $row['count'];
        $totalUnread += ($row['related_type'] === 'unread') ? $row['count'] : 0;
    }
}

// Get recent lost and found items submitted by any user (except the current user)
$recentItemsQuery = "(
    SELECT 'lost' as type, li.lost_item_id as id, li.description, 
           li.location_lost as location, li.date_lost as item_date, 
           li.created_at, u.user_name, li.image_urls
    FROM lost_item li
    JOIN USER u ON li.user_id = u.user_id
    WHERE li.user_id != ?
    ORDER BY li.created_at DESC
    LIMIT 5
) 
UNION ALL
(
    SELECT 'found' as type, fi.found_item_id as id, fi.description, 
           fi.location_found as location, fi.date_found as item_date, 
           fi.created_at, u.user_name, fi.image_urls
    FROM found_item fi
    JOIN USER u ON fi.user_id = u.user_id
    WHERE fi.user_id != ?
    ORDER BY fi.created_at DESC
    LIMIT 5
)
ORDER BY created_at DESC
LIMIT 10";

$recentStmt = $conn->prepare($recentItemsQuery);
$recentStmt->bind_param('ii', $userId, $userId);
$recentStmt->execute();
$recentItemsResult = $recentStmt->get_result();
$recentItems = $recentItemsResult->fetch_all(MYSQLI_ASSOC);
$recentStmt->close();

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $query = "UPDATE notification 
              SET is_read = 1, read_at = NOW() 
              WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
    
    // Refresh the page to show updated read status
    header("Location: notification.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications - FindIt</title>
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
            --text-primary: #2d3748;
            --text-secondary: #718096;
            --text-light: #f8f9fa;
            --bg-light: #f5f7fa;
            --bg-dark-transparent: rgba(45, 55, 72, 0.95);
            --glass-bg: rgba(255, 255, 255, 0.85);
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
            padding-top: 80px;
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

        /* Navigation Styles */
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
        }

        .nav-link:hover::after {
            width: 100%;
            left: 0;
        }

        .nav-link.active {
            color: #fff !important;
            font-weight: 600;
        }

        .nav-link.active::after {
            width: 100%;
            left: 0;
            background: var(--primary-gradient);
        }

        /* Notification specific styles */
        .notification-item {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius-sm);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-light);
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-heavy);
        }

        .notification-unread {
            border-left: 4px solid #667eea;
            background: rgba(102, 126, 234, 0.1);
        }

        .notification-time {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .content-section {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            margin: 2rem auto;
            box-shadow: var(--shadow-light);
            border: 1px solid var(--glass-border);
        }

        .btn-outline-primary {
            border-color: #667eea;
            color: #667eea;
        }

        .btn-outline-primary:hover {
            background: var(--primary-gradient);
            border-color: #667eea;
        }

        .alert {
            border-radius: var(--border-radius-sm);
            border: none;
            box-shadow: var(--shadow-light);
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
                        <a class="nav-link active" href="notification.php"><i class="fas fa-bell me-2"></i>Notifications <span class="badge bg-danger" id="notification-count"></span></a>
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

    <div class="container content-section">
        <div class="row">
            <!-- All Notifications Column -->
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-bell me-2"></i>All Notifications</h2>
                        <div class="mt-2">
                            <span class="badge bg-primary me-2">Total: <?php echo $totalNotifications; ?></span>
                            <span class="badge bg-warning text-dark me-2">Unread: <?php echo $totalUnread; ?></span>
                            <a href="?mark_all_read=1" class="btn btn-primary btn-sm">
                                <i class="fas fa-check-double me-1"></i> Mark all as read
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Notification Stats -->
                <div class="row mb-4">
                    <?php foreach ($notificationStats as $type => $count): ?>
                        <div class="col-md-3 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h5 class="card-title mb-1"><?php echo ucfirst(str_replace('_', ' ', $type)); ?></h5>
                                    <p class="display-6 mb-0"><?php echo $count; ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Notifications List -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <?php if (empty($allNotifications)): ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p class="h5">No notifications found in the system</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($allNotifications as $notification): 
                                    $timeAgo = timeAgo($notification['created_at']);
                                    $icon = getNotificationIcon($notification['related_type']);
                                    $isRead = $notification['is_read'];
                                    $bgClass = $isRead ? '' : 'bg-light';
                                ?>
                                    <div class="list-group-item border-0 py-3 <?php echo $bgClass; ?>">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0 me-3">
                                                <div class="bg-<?php echo $isRead ? 'light' : 'primary'; ?> text-<?php echo $isRead ? 'muted' : 'white'; ?> rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                    <i class="fas <?php echo $icon; ?>"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1">
                                                            <?php echo htmlspecialchars($notification['title']); ?>
                                                            <span class="badge bg-info ms-2">
                                                                <?php echo ucfirst($notification['related_type'] ?? 'N/A'); ?>
                                                            </span>
                                                        </h6>
                                                        <p class="mb-1">
                                                            <?php echo htmlspecialchars($notification['message']); ?>
                                                        </p>
                                                    </div>
                                                    <small class="text-muted" title="<?php echo $notification['created_at']; ?>">
                                                        <?php echo $timeAgo; ?>
                                                    </small>
                                                </div>
                                                <div class="mt-2 text-muted small">
                                                    <i class="fas fa-user-circle me-1"></i>
                                                    <?php echo htmlspecialchars($notification['recipient_name']); ?>
                                                    <span class="mx-2">•</span>
                                                    <i class="fas fa-hashtag"></i>
                                                    #<?php echo $notification['notification_id']; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enable Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Handle notification click for unread items
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (this.classList.contains('notification-unread')) {
                    // If it's an unread notification, first mark it as read
                    e.preventDefault();
                    const url = this.getAttribute('href');
                    
                    // Mark as read via AJAX
                    fetch(url, { credentials: 'same-origin' })
                        .then(() => {
                            // Update UI
                            this.classList.remove('notification-unread');
                            this.querySelector('.fa-circle').remove();
                            // Navigate to the action URL
                            window.location.href = url.includes('mark_as_read') ? 
                                url.split('redirect=')[1] : url;
                        });
                }
            });
        });
    </script>
</body>
</html>

<?php
/**
 * Format timestamp as time ago
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $timeDiff = time() - $time;
    
    $intervals = array(
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
        1 => 'second'
    );
    
    foreach ($intervals as $seconds => $label) {
        $interval = floor($timeDiff / $seconds);
        
        if ($interval >= 1) {
            if ($interval === 1) {
                return $interval . ' ' . $label . ' ago';
            } else {
                return $interval . ' ' . $label . 's ago';
            }
        }
    }
    
    return 'just now';
}

/**
 * Get appropriate icon for notification type
 */
function getNotificationIcon($type) {
    switch ($type) {
        case 'lost_item':
            return 'fas fa-search-location text-warning';
        case 'found_item':
            return 'fas fa-search-dollar text-success';
        case 'claim':
            return 'fas fa-hand-holding-heart text-danger';
        case 'message':
            return 'fas fa-envelope text-info';
        default:
            return 'fas fa-bell text-primary';
    }
}
?>
