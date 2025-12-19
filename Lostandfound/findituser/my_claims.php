<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get lost item claims where user is the claimer or owner
$lost_claims_query = "SELECT 
                        lc.claim_id,
                        lc.status,
                        lc.created_at,
                        lc.claimer_user_id,
                        lc.item_owner_user_id,
                        li.description as item_description,
                        li.image_urls,
                        claimer.user_name as claimer_name,
                        owner.user_name as owner_name
                    FROM lost_claim lc
                    JOIN lost_item li ON lc.lost_item_id = li.lost_item_id
                    JOIN USER claimer ON lc.claimer_user_id = claimer.user_id
                    JOIN USER owner ON lc.item_owner_user_id = owner.user_id
                    WHERE lc.claimer_user_id = ? OR lc.item_owner_user_id = ?
                    ORDER BY lc.created_at DESC";

$stmt = $conn->prepare($lost_claims_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$lost_claims_result = $stmt->get_result();
$lost_claims = [];
while ($row = $lost_claims_result->fetch_assoc()) {
    $row['is_owner'] = ($row['item_owner_user_id'] == $user_id);
    $lost_claims[] = $row;
}
$stmt->close();

// Get found item claims where user is the claimer or owner
$found_claims_query = "SELECT 
                        fc.claim_id,
                        fc.status,
                        fc.created_at,
                        fc.claimer_user_id,
                        fc.item_owner_user_id,
                        fi.description as item_description,
                        fi.image_urls,
                        claimer.user_name as claimer_name,
                        owner.user_name as owner_name
                    FROM found_claim fc
                    JOIN found_item fi ON fc.found_item_id = fi.found_item_id
                    JOIN USER claimer ON fc.claimer_user_id = claimer.user_id
                    JOIN USER owner ON fc.item_owner_user_id = owner.user_id
                    WHERE fc.claimer_user_id = ? OR fc.item_owner_user_id = ?
                    ORDER BY fc.created_at DESC";

$stmt = $conn->prepare($found_claims_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$found_claims_result = $stmt->get_result();
$found_claims = [];
while ($row = $found_claims_result->fetch_assoc()) {
    $row['is_owner'] = ($row['item_owner_user_id'] == $user_id);
    $found_claims[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Claims - FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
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

        .dropdown-menu {
            background: rgba(45, 55, 72, 0.98);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 10px;
            padding: 0.5rem 0;
            margin-top: 10px;
            box-shadow: var(--shadow-heavy);
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.5rem 1.5rem;
            transition: all 0.2s;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            transform: translateX(5px);
        }

        .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.1);
            margin: 0.5rem 0;
        }

        .badge {
            font-size: 0.7rem;
            padding: 0.3rem 0.6rem;
            border-radius: 50px;
            font-weight: 600;
        }
        .claim-card {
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
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="home.php"><i class="fas fa-map-marker-alt me-2"></i>FindIt</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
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
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="my_claims.php"><i class="fas fa-hand-holding-heart me-2"></i>My Claims</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <span class="nav-link navbar-welcome-message"><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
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

    <div class="container py-5" style="padding-top: 80px !important;">
        <h1 class="mb-4">My Claims</h1>
        
        <!-- Lost Item Claims -->
        <h3 class="section-title">Lost Item Claims</h3>
        <?php if (!empty($lost_claims)): ?>
            <div class="row">
                <?php foreach ($lost_claims as $claim): 
                    $images = json_decode($claim['image_urls'] ?? '[]', true);
                    $first_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/300x200?text=No+Image';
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
                                <img src="<?php echo htmlspecialchars($first_image); ?>" class="card-img-top claim-image" alt="Item image">
                                <span class="badge <?php echo $status_class; ?> status-badge">
                                    <?php echo ucfirst(htmlspecialchars($claim['status'])); ?>
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">Lost Item Claim</h5>
                                <p class="card-text text-muted">
                                    <?php echo strlen($claim['item_description']) > 100 
                                        ? substr($claim['item_description'], 0, 97) . '...' 
                                        : $claim['item_description']; ?>
                                </p>
                                <div class="mt-auto">
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <?php echo $claim['is_owner'] ? 'Claimed by' : 'Claimed from'; ?>: 
                                            <strong><?php echo htmlspecialchars($claim['is_owner'] ? $claim['claimer_name'] : $claim['owner_name']); ?></strong>
                                        </small>
                                    </p>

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
                <p>You haven't made or received any claims for lost items yet.</p>
            </div>
        <?php endif; ?>

        <!-- Found Item Claims -->
        <h3 class="section-title mt-5">Found Item Claims</h3>
        <?php if (!empty($found_claims)): ?>
            <div class="row">
                <?php foreach ($found_claims as $claim): 
                    $images = json_decode($claim['image_urls'] ?? '[]', true);
                    $first_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/300x200?text=No+Image';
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
                                <img src="<?php echo htmlspecialchars($first_image); ?>" class="card-img-top claim-image" alt="Item image">
                                <span class="badge <?php echo $status_class; ?> status-badge">
                                    <?php echo ucfirst(htmlspecialchars($claim['status'])); ?>
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">Found Item Claim</h5>
                                <p class="card-text text-muted">
                                    <?php echo strlen($claim['item_description']) > 100 
                                        ? substr($claim['item_description'], 0, 97) . '...' 
                                        : $claim['item_description']; ?>
                                </p>
                                <div class="mt-auto">
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <?php echo $claim['is_owner'] ? 'Claimed by' : 'Claimed from'; ?>: 
                                            <strong><?php echo htmlspecialchars($claim['is_owner'] ? $claim['claimer_name'] : $claim['owner_name']); ?></strong>
                                        </small>
                                    </p>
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
                <p>You haven't made or received any claims for found items yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    
    <!-- Initialize Bootstrap components -->
    <script>
        // Initialize all tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Initialize all dropdowns
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
    </script>
</body>
</html>
