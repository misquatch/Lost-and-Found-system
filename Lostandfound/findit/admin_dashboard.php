<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session and check if user is logged in
session_start();

// Check if user is not logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Redirect to login page
    header("Location: admin_login.php");
    exit();
}

$host = "localhost";
$user = "root";
$password = "";
$db = "findit";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Total Lost Items
$resLost = $conn->query("SELECT COUNT(*) as count FROM lost_item");
if (!$resLost) { die("Lost Item Query Error: " . $conn->error); }
$totalLostItems = $resLost->fetch_assoc()['count'];

// Total Found Items
$resFound = $conn->query("SELECT COUNT(*) as count FROM found_item");
if (!$resFound) { die("Found Item Query Error: " . $conn->error); }
$totalFoundItems = $resFound->fetch_assoc()['count'];

// Active Users
$resUsers = $conn->query("SELECT COUNT(*) as count FROM USER");
if (!$resUsers) { die("User Query Error: " . $conn->error); }
$activeUsers = $resUsers->fetch_assoc()['count'];

// Total Claim Items
$resClaims = $conn->query("SELECT (SELECT COUNT(*) FROM found_claim) + (SELECT COUNT(*) FROM lost_claim) as count");
if (!$resClaims) { die("Claim Query Error: " . $conn->error); }
$totalClaimItems = $resClaims->fetch_assoc()['count'];

// Fetch Recent Activities
$recent_activities = [];
$limit = 3; // Number of items per activity type

// New Users
$user_sql = "SELECT user_name, email, created_at FROM USER ORDER BY created_at DESC LIMIT $limit";
$user_result = $conn->query($user_sql);
if ($user_result) {
    while ($row = $user_result->fetch_assoc()) {
        $recent_activities[] = [
            'type' => 'New User',
            'description' => 'Registered: ' . htmlspecialchars($row['user_name']) . ' (' . htmlspecialchars($row['email']) . ')',
            'timestamp' => strtotime($row['created_at'])
        ];
    }
}

// New Lost Items
$lost_item_sql = "SELECT description, date_lost, location_lost, created_at FROM lost_item ORDER BY created_at DESC LIMIT $limit";
$lost_item_result = $conn->query($lost_item_sql);
if ($lost_item_result) {
    while ($row = $lost_item_result->fetch_assoc()) {
        $recent_activities[] = [
            'type' => 'Lost Item',
            'description' => 'Reported: ' . htmlspecialchars(substr($row['description'], 0, 50)) . '... (Lost at: ' . htmlspecialchars($row['location_lost']) . ')',
            'timestamp' => strtotime($row['created_at'])
        ];
    }
}

// New Found Items
$found_item_sql = "SELECT description, date_found, location_found, created_at FROM found_item ORDER BY created_at DESC LIMIT $limit";
$found_item_result = $conn->query($found_item_sql);
if ($found_item_result) {
    while ($row = $found_item_result->fetch_assoc()) {
        $recent_activities[] = [
            'type' => 'Found Item',
            'description' => 'Reported: ' . htmlspecialchars(substr($row['description'], 0, 50)) . '... (Found at: ' . htmlspecialchars($row['location_found']) . ')',
            'timestamp' => strtotime($row['created_at'])
        ];
    }
}

// New Claims
$claim_sql = "
    SELECT 
        fc.claim_id, 
        'found' as claim_type, 
        fc.created_at, 
        u.user_name AS claimer_name 
    FROM found_claim fc 
    JOIN USER u ON fc.claimer_user_id = u.user_id 
    
    UNION ALL
    
    SELECT 
        lc.claim_id, 
        'lost' as claim_type, 
        lc.created_at, 
        u2.user_name AS claimer_name 
    FROM lost_claim lc 
    JOIN USER u2 ON lc.claimer_user_id = u2.user_id 
    
    ORDER BY created_at DESC 
    LIMIT $limit";

$claim_result = $conn->query($claim_sql);
if ($claim_result) {
    while ($row = $claim_result->fetch_assoc()) {
        $recent_activities[] = [
            'type' => 'New ' . ucfirst($row['claim_type']) . ' Claim',
            'description' => 'Submitted by ' . htmlspecialchars($row['claimer_name']) . ' (ID: ' . $row['claim_id'] . ')',
            'timestamp' => strtotime($row['created_at'])
        ];
    }
}

// Sort all activities by timestamp descending
usort($recent_activities, function ($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});

// Limit total activities displayed
$recent_activities = array_slice($recent_activities, 0, 5);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindIt - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --light-color: #f5f6fa;
            --dark-color: #2c3e50;
            --text-color: #2c3e50;
            --sidebar-width: 250px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background-color: var(--primary-color);
            position: fixed;
            left: 0;
            top: 0;
            padding: 20px 0;
            color: white;
        }
        
        .logo {
            padding: 0 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo i {
            margin-right: 10px;
            color: var(--accent-color);
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-menu li {
            margin-bottom: 5px;
            position: relative;
        }
        
        .nav-menu li a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            transition: background-color 0.3s;
        }
        
        .nav-menu li a:hover {
            background-color: var(--secondary-color);
        }
        
        .nav-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            left: 100%;
            top: 0;
            background-color: var(--primary-color);
            min-width: 180px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 4px;
            z-index: 100;
            padding: 0;
        }
        
        .dropdown:hover > .dropdown-menu, .dropdown:focus-within > .dropdown-menu {
            display: block;
        }
        
        .dropdown-menu li {
            margin-bottom: 0;
        }
        
        .dropdown-menu li a {
            padding: 12px 20px;
            color: white;
            background: none;
            border-radius: 0;
        }
        
        .dropdown-menu li a:hover {
            background-color: var(--secondary-color);
        }
        
        .dropdown-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 20px;
        }
        
        .dashboard-header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .dashboard-header h1 {
            font-size: 24px;
            color: var(--text-color);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: var(--text-color);
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 24px;
            font-weight: bold;
            color: var(--accent-color);
        }
        
        .recent-activity {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .recent-activity h2 {
            margin-bottom: 20px;
            color: var(--text-color);
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-list li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .activity-list li:last-child {
            border-bottom: none;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
            }
            
            .logo span {
                display: none;
            }
            
            .nav-menu li a span {
                display: none;
            }
            
            .main-content {
                margin-left: 60px;
                width: calc(100% - 60px);
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-search-location"></i>
            <span>FindIt</span>
        </div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle"><i class="fas fa-eye"></i> <span>View Menu</span> <i class="fas fa-caret-down" style="margin-left:auto;"></i></a>
                <ul class="dropdown-menu">
                    <li><a href="view_lost.php"><i class="fas fa-search"></i> <span>View Lost</span></a></li>
                    <li><a href="view_found.php"><i class="fas fa-search"></i> <span>View Found</span></a></li>
                    <li><a href="my_claims.php"><i class="fas fa-clipboard-check"></i> <span>View Claim</span></a></li>
                </ul>
            </li>
            <li><a href="user_credential.php"><i class="fas fa-list"></i> <span>User Credentials</span></a></li>
            <li><a href="category.php"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Dashboard Overview</h1>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Lost Items</h3>
                <p><?php echo $totalLostItems; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Found Items</h3>
                <p><?php echo $totalFoundItems; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Claim Items</h3>
                <p><?php echo $totalClaimItems; ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Users</h3>
                <p><?php echo $activeUsers; ?></p>
            </div>
        </div>

        <div class="recent-activity">
            <h2>Recent Activity</h2>
            <ul class="activity-list">
                <?php if (!empty($recent_activities)): ?>
                    <?php foreach ($recent_activities as $activity): ?>
                        <li>
                            <strong><?php echo $activity['type']; ?>:</strong>
                            <?php echo $activity['description']; ?>
                            <span style="font-size: 0.8em; color: #777; float: right;"><?php echo date('M d, Y H:i', $activity['timestamp']); ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>No recent activity.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <footer style="width:100%;text-align:center;padding:16px 0;background:var(--primary-color);color:#fff;position:fixed;left:0;bottom:0;z-index:999;border-top:1px solid #e0e0e0;">
        © 2025 FindIt All right reserved
    </footer>
</body>
</html>