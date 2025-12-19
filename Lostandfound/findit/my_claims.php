<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// For lost item claims
$lost_claims_query = "SELECT 
                    lc.claim_id,
                    lc.status,
                    lc.created_at,
                    lc.claimer_user_id,
                    lc.item_owner_user_id,
                    li.lost_item_id,
                    li.description as item_description,
                    li.image_urls,
                    claimer.user_name as claimer_name,
                    claimer.email as claimer_email,
                    owner.user_name as owner_name,
                    owner.email as owner_email
                FROM lost_claim lc
                JOIN lost_item li ON lc.lost_item_id = li.lost_item_id
                JOIN USER claimer ON lc.claimer_user_id = claimer.user_id
                JOIN USER owner ON lc.item_owner_user_id = owner.user_id".
                (!$is_admin ? " WHERE lc.claimer_user_id = ? OR lc.item_owner_user_id = ?" : "").
                " ORDER BY lc.created_at DESC";

$stmt = $conn->prepare($lost_claims_query);
if (!$is_admin) {
    $stmt->bind_param("ii", $user_id, $user_id);
}
$stmt->execute();
$lost_claims_result = $stmt->get_result();
$lost_claims = [];
while ($row = $lost_claims_result->fetch_assoc()) {
    $row['is_owner'] = ($row['item_owner_user_id'] == $user_id);
    $row['is_admin'] = $is_admin;
    $lost_claims[] = $row;
}
$stmt->close();

// For found item claims
$found_claims_query = "SELECT 
                    fc.claim_id,
                    fc.status,
                    fc.created_at,
                    fc.claimer_user_id,
                    fc.item_owner_user_id,
                    fi.found_item_id,
                    fi.description as item_description,
                    fi.image_urls,
                    claimer.user_name as claimer_name,
                    claimer.email as claimer_email,
                    owner.user_name as owner_name,
                    owner.email as owner_email
                FROM found_claim fc
                JOIN found_item fi ON fc.found_item_id = fi.found_item_id
                JOIN USER claimer ON fc.claimer_user_id = claimer.user_id
                JOIN USER owner ON fc.item_owner_user_id = owner.user_id".
                (!$is_admin ? " WHERE fc.claimer_user_id = ? OR fc.item_owner_user_id = ?" : "").
                " ORDER BY fc.created_at DESC";

$stmt = $conn->prepare($found_claims_query);
if (!$is_admin) {
    $stmt->bind_param("ii", $user_id, $user_id);
}
$stmt->execute();
$found_claims_result = $stmt->get_result();
$found_claims = [];
while ($row = $found_claims_result->fetch_assoc()) {
    $row['is_owner'] = ($row['item_owner_user_id'] == $user_id);
    $row['is_admin'] = $is_admin;
    $found_claims[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_admin ? 'All Claims' : 'My Claims'; ?> - FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f6fa;
            display: flex;
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            height: 100vh;
            position: fixed;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .logo {
            padding: 20px;
            font-size: 1.5rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo i {
            font-size: 1.8rem;
            color: var(--accent-color);
        }
        
        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .nav-menu li a {
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-menu li a:hover, .nav-menu li a.active {
            background-color: var(--secondary-color);
            border-left: 4px solid var(--accent-color);
        }
        
        .nav-menu li a i {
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
        
        .dropdown-menu li a {
            padding: 12px 20px;
            font-size: 0.9rem;
        }
        
        .dropdown-menu.show {
            display: block;
        }
        
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
            transition: all 0.3s;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
            }
            
            .sidebar .logo span,
            .sidebar .nav-menu span {
                display: none;
            }
            
            .main-content {
                margin-left: 60px;
                width: calc(100% - 60px);
            }
        }
        /* Enhanced Card Styles */
        /* Enhanced Card Styles */
        .claim-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 1.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .claim-card:hover {
            transform: translateY(-5px) scale(1.01);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
            border-color: rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, #2c3e50, #1a252f);
            color: white;
            font-weight: 600;
            padding: 16px 24px;
            border-bottom: none;
            position: relative;
            overflow: hidden;
        }
        
        .card-header:after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            pointer-events: none;
        }
        
        .card-body {
            padding: 1.75rem;
            position: relative;
        }
        
        .card-text {
            margin-bottom: 1rem;
            color: #4a5568;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .card-text strong {
            color: #2d3748;
            min-width: 140px;
            display: inline-block;
            font-weight: 600;
        }
        
        /* Enhanced Status Badges */
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        
        .status-badge i {
            font-size: 0.7em;
        }
        
        .status-pending { 
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }
        
        .status-approved { 
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }
        
        .status-rejected { 
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .status-cancelled { 
            background: linear-gradient(135deg, #7f8c8d, #6c7a7d);
            color: white;
        }
        
        .status-completed { 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .status-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        /* Enhanced Action Buttons */
        .btn-action {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .btn-action i {
            font-size: 0.9em;
            transition: transform 0.2s ease;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .btn-action:active {
            transform: translateY(0);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .btn-action:after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(255,255,255,0.2), rgba(255,255,255,0));
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        
        .btn-action:hover:after {
            opacity: 1;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color), #2980b9);
            color: white;
        }
        
        .btn-outline-primary {
            background: transparent;
            border: 2px solid var(--accent-color);
            color: var(--accent-color);
        }
        
        .btn-outline-primary:hover {
            background: var(--accent-color);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }
        
        /* Enhanced Section Headers */
        .section-title {
            color: var(--primary-color);
            position: relative;
            padding: 0 0 15px 0;
            margin: 3rem 0 2rem;
            font-weight: 700;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .section-title:before {
            content: '';
            display: block;
            width: 8px;
            height: 30px;
            background: linear-gradient(to bottom, var(--accent-color), #3498db);
            border-radius: 4px;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-color), rgba(52, 152, 219, 0.3));
            border-radius: 3px;
            transition: width 0.3s ease;
        }
        
        .section-title:hover:after {
            width: 120px;
        }
        
        .section-subtitle {
            color: #6b7280;
            font-size: 1.1rem;
            margin-top: 0.5rem;
            font-weight: 400;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #bdc3c7;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .card-body {
                padding: 1.25rem;
            }
            
            .btn-action {
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }
        }
            transition: transform 0.2s;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .claim-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        .claim-image {
            height: 150px;
            object-fit: cover;
            width: 100%;
        }
        .status-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        .section-title {
            position: relative;
            margin: 2rem 0 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
        }
        .section-title:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -2px;
            width: 100px;
            height: 2px;
            background: #0d6efd;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .admin-info {
            background-color: #f8f9fa;
            padding: 0.5rem;
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }
        .admin-info p {
            margin-bottom: 0.25rem;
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
                <a href="#" class="dropdown-toggle"><i class="fas fa-eye"></i> <span>View Menu</span></a>
                <ul class="dropdown-menu">
                    <li><a href="view_lost.php"><i class="fas fa-search"></i> <span>View Lost</span></a></li>
                    <li><a href="view_found.php"><i class="fas fa-search"></i> <span>View Found</span></a></li>
                    <li><a href="my_claims.php" class="active"><i class="fas fa-clipboard-check"></i> <span>View Claim</span></a></li>
                </ul>
            </li>
            <li><a href="user_credential.php"><i class="fas fa-list"></i> <span>User Credentials</span></a></li>
            <li><a href="category.php"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="container py-5">
        <h1 class="mb-4"><?php echo $is_admin ? 'All Claims' : 'My Claims'; ?></h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
        <?php endif; ?>
        
        <!-- Lost Item Claims -->
        <h3 class="section-title">Lost Item Claims</h3>
        <?php if (!empty($lost_claims)): ?>
            <div class="row">
                <?php foreach ($lost_claims as $claim): 
                    $images = json_decode($claim['image_urls'] ?? '[]', true);
                    $first_image = !empty($images) ? '/findituser/uploads/lost_items/' . basename($images[0]) : 'https://via.placeholder.com/300x200?text=No+Image';
                    $status_class = [
                        'pending' => 'bg-warning',
                        'approved' => 'bg-success',
                        'rejected' => 'bg-danger',
                        'cancelled' => 'bg-secondary',
                        'completed' => 'bg-info'
                    ][$claim['status']] ?? 'bg-secondary';
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card claim-card h-100">
                            <div class="position-relative">
                                <img src="<?php echo htmlspecialchars($first_image); ?>" class="card-img-top claim-image" alt="Item image" onerror="this.src='https://via.placeholder.com/300x200?text=Image+Not+Found';">
                                <span class="badge <?php echo $status_class; ?> status-badge">
                                    <?php echo ucfirst(htmlspecialchars($claim['status'])); ?>
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">Lost Item Claim #<?php echo $claim['claim_id']; ?></h5>
                                <p class="card-text text-muted">
                                    <?php echo strlen($claim['item_description']) > 100 
                                        ? substr($claim['item_description'], 0, 97) . '...' 
                                        : $claim['item_description']; ?>
                                </p>
                                <div class="mt-auto">
                                    <?php if ($claim['is_admin']): ?>
                                    <div class="admin-info">
                                        <p class="mb-1">
                                            <small class="text-muted">Claimer: 
                                                <strong><?php echo htmlspecialchars($claim['claimer_name']); ?></strong> 
                                                (<?php echo htmlspecialchars($claim['claimer_email']); ?>)
                                            </small>
                                        </p>
                                        <p class="mb-1">
                                            <small class="text-muted">Owner: 
                                                <strong><?php echo htmlspecialchars($claim['owner_name']); ?></strong> 
                                                (<?php echo htmlspecialchars($claim['owner_email']); ?>)
                                            </small>
                                        </p>
                                    </div>
                                    <?php else: ?>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <?php echo $claim['is_owner'] ? 'Claimed by' : 'Claimed from'; ?>: 
                                            <strong><?php echo htmlspecialchars($claim['is_owner'] ? $claim['claimer_name'] : $claim['owner_name']); ?></strong>
                                        </small>
                                    </p>
                                    <?php endif; ?>
                                    <a href="view_lostclaim.php?id=<?php echo $claim['claim_id']; ?>" class="btn btn-primary btn-sm">
                                        View Details
                                    </a>
                                     <?php if ($claim['is_admin'] && $claim['status'] === 'pending'): ?>
                                        <div class="mt-2">
                                            <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&status=approved&type=lost" class="btn btn-success btn-sm">Approve</a>
                                            <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&status=rejected&type=lost" class="btn btn-danger btn-sm">Reject</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer text-muted">
                                <small>Claimed on <?php echo date('M d, Y', strtotime($claim['created_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <h4>No Lost Item Claims</h4>
                <p><?php echo $is_admin ? 'There are no lost item claims yet.' : 'You haven\'t made or received any claims for lost items yet.'; ?></p>
            </div>
        <?php endif; ?>

        <!-- Found Item Claims -->
        <h3 class="section-title mt-5">Found Item Claims</h3>
        <?php if (!empty($found_claims)): ?>
            <div class="row">
                <?php foreach ($found_claims as $claim): 
                    $images = json_decode($claim['image_urls'] ?? '[]', true);
                    $first_image = !empty($images) ? '/findituser/uploads/found_items/' . basename($images[0]) : 'https://via.placeholder.com/300x200?text=No+Image';
                    $status_class = [
                        'pending' => 'bg-warning',
                        'approved' => 'bg-success',
                        'rejected' => 'bg-danger',
                        'cancelled' => 'bg-secondary',
                        'completed' => 'bg-info'
                    ][$claim['status']] ?? 'bg-secondary';
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card claim-card h-100">
                            <div class="position-relative">
                                <img src="<?php echo htmlspecialchars($first_image); ?>" class="card-img-top claim-image" alt="Item image" onerror="this.src='https://via.placeholder.com/300x200?text=Image+Not+Found';">
                                <span class="badge <?php echo $status_class; ?> status-badge">
                                    <?php echo ucfirst(htmlspecialchars($claim['status'])); ?>
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">Found Item Claim #<?php echo $claim['claim_id']; ?></h5>
                                <p class="card-text text-muted">
                                    <?php echo strlen($claim['item_description']) > 100 
                                        ? substr($claim['item_description'], 0, 97) . '...' 
                                        : $claim['item_description']; ?>
                                </p>
                                <div class="mt-auto">
                                    <?php if ($claim['is_admin']): ?>
                                    <div class="admin-info">
                                        <p class="mb-1">
                                            <small class="text-muted">Claimer: 
                                                <strong><?php echo htmlspecialchars($claim['claimer_name']); ?></strong> 
                                                (<?php echo htmlspecialchars($claim['claimer_email']); ?>)
                                            </small>
                                        </p>
                                        <p class="mb-1">
                                            <small class="text-muted">Owner: 
                                                <strong><?php echo htmlspecialchars($claim['owner_name']); ?></strong> 
                                                (<?php echo htmlspecialchars($claim['owner_email']); ?>)
                                            </small>
                                        </p>
                                    </div>
                                    <?php else: ?>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <?php echo $claim['is_owner'] ? 'Claimed by' : 'Claimed from'; ?>: 
                                            <strong><?php echo htmlspecialchars($claim['is_owner'] ? $claim['claimer_name'] : $claim['owner_name']); ?></strong>
                                        </small>
                                    </p>
                                    <?php endif; ?>
                                    <a href="view_foundclaim.php?id=<?php echo $claim['claim_id']; ?>" class="btn btn-primary btn-sm">
                                        View Details
                                    </a>
                                     <?php if ($claim['is_admin'] && $claim['status'] === 'pending'): ?>
                                        <div class="mt-2">
                                            <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&status=approved&type=found" class="btn btn-success btn-sm">Approve</a>
                                            <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&status=rejected&type=found" class="btn btn-danger btn-sm">Reject</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer text-muted">
                                <small>Claimed on <?php echo date('M d, Y', strtotime($claim['created_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <h4>No Found Item Claims</h4>
                <p><?php echo $is_admin ? 'There are no found item claims yet.' : 'You haven\'t made or received any claims for found items yet.'; ?></p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle dropdown menu
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle dropdown on click
            const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
            
            dropdownToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Close all other open dropdowns
                    dropdownToggles.forEach(t => {
                        if (t !== this) {
                            const otherMenu = t.nextElementSibling;
                            if (otherMenu.classList.contains('dropdown-menu')) {
                                otherMenu.classList.remove('show');
                            }
                        }
                    });
                    
                    // Toggle current dropdown
                    const dropdownMenu = this.nextElementSibling;
                    if (dropdownMenu.classList.contains('dropdown-menu')) {
                        dropdownMenu.classList.toggle('show');
                    }
                });
            });
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function() {
                document.querySelectorAll('.dropdown-menu').forEach(menu => {
                    menu.classList.remove('show');
                });
            });
            
            // Prevent dropdown from closing when clicking inside it
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            });
        });
    </script>
</body>
</html>
