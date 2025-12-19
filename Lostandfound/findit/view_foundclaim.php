<?php
require_once 'findit_db.php';
session_start();

// Check if user is logged in as admin or regular user
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['admin_logged_in']);

$claim_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$claim_id) {
    die('Invalid claim ID');
}

$user_id = $_SESSION['user_id'];

// Admin is already set from above

// Get claim details with user and item information
$query = "SELECT 
            fc.*,
            claimer.user_name as claimer_name,
            owner.user_name as owner_name,
            fi.description as item_description,
            fi.date_found,
            fi.location_found,
            claimer.user_id as claimer_id,
            owner.user_id as owner_id
          FROM found_claim fc
          JOIN USER claimer ON fc.claimer_user_id = claimer.user_id
          JOIN USER owner ON fc.item_owner_user_id = owner.user_id
          JOIN found_item fi ON fc.found_item_id = fi.found_item_id
          WHERE fc.claim_id = ?";

// Add user access control for regular users
if ($is_admin) {
    // Admin can see all claims
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $claim_id);
} else {
    // Regular users can only see their own claims
    $query .= " AND (fc.claimer_user_id = ? OR fc.item_owner_user_id = ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iii", $claim_id, $user_id, $user_id);
}
$stmt->execute();
$result = $stmt->get_result();
$claim = $result->fetch_assoc();
$stmt->close();

if (!$claim) {
    die('Claim not found or access denied');
}

// Decode JSON fields
$proof_images = json_decode($claim['proof_image_urls'] ?? '[]', true);
$id_documents = json_decode($claim['claimer_id_documents'] ?? '[]', true);
$item_images = json_decode($claim['found_item_image_urls'] ?? '[]', true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Found Item Claim - FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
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
            font-size: 0.9rem;
        }
        
        .dropdown-menu li a:hover, .dropdown-menu li a.active {
            background-color: var(--secondary-color);
        }
        
        .dropdown-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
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
        .claim-container { max-width: 1000px; margin: 2rem auto; padding: 2rem; }
        .gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .gallery img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; cursor: pointer; }
        .status-badge { font-size: 1rem; padding: 0.5rem 1rem; }
        .section { margin-bottom: 2rem; }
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
                    <li><a href="my_claims.php"><i class="fas fa-clipboard-check"></i> <span>View Claim</span></a></li>
                </ul>
            </li>
            <li><a href="user_credential.php"><i class="fas fa-list"></i> <span>User Credentials</span></a></li>
            <li><a href="category.php"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="container claim-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Found Item Claim #<?php echo htmlspecialchars($claim['claim_id']); ?></h2>
            
        </div>

        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Claim Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Claimed by:</strong> <?php echo htmlspecialchars($claim['claimer_name']); ?></p>
                        <p><strong>Item Owner:</strong> <?php echo htmlspecialchars($claim['owner_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Date Claimed:</strong> <?php echo date('M d, Y H:i', strtotime($claim['created_at'])); ?></p>
                        <p><strong>Item Found On:</strong> <?php echo date('M d, Y', strtotime($claim['date_found'])); ?></p>
                        <p><strong>Location Found:</strong> <?php echo htmlspecialchars($claim['location_found']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Item Description</h5>
            </div>
            <div class="card-body">
                <p><?php echo nl2br(htmlspecialchars($claim['item_description'])); ?></p>
                <?php if (!empty($item_images)): ?>
                    <h6 class="mt-3">Item Images:</h6>
                    <div class="gallery">
                        <?php foreach ($item_images as $image): ?>
                            <a href="../findituser/uploads/found_items/<?php echo htmlspecialchars(basename($image)); ?>" data-lightbox="item-images">
                                <img src="../findituser/uploads/found_items/<?php echo htmlspecialchars(basename($image)); ?>" alt="Item image" onerror="this.src='https://via.placeholder.com/300x200?text=Image+Not+Found';">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Claimer's Statement</h5>
            </div>
            <div class="card-body">
                <p><?php echo nl2br(htmlspecialchars($claim['description'])); ?></p>
                
                <?php if (!empty($proof_images)): ?>
                    <h6 class="mt-3">Proof Images:</h6>
                    <div class="gallery">
                        <?php foreach ($proof_images as $image): ?>
                            <a href="../findit/uploads/claim_proofs/<?php echo htmlspecialchars(basename($image)); ?>" data-lightbox="proof-images">
                                <img src="../findit/uploads/claim_proofs/<?php echo htmlspecialchars(basename($image)); ?>" alt="Proof image" onerror="this.src='https://via.placeholder.com/300x200?text=Image+Not+Found';">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($id_documents) && $_SESSION['user_id'] == $claim['item_owner_user_id']): ?>
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Claimer's ID Documents</h5>
            </div>
            <div class="card-body">
                <div class="gallery">
                    <?php foreach ($id_documents as $doc): ?>
                        <a href="<?php echo htmlspecialchars($doc); ?>" data-lightbox="id-docs">
                            <img src="<?php echo htmlspecialchars($doc); ?>" alt="ID Document">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($is_admin && isset($claim['status']) && $claim['status'] == 'pending'): ?>
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Update Claim Status</h5>
            </div>
            <div class="card-body">
                <div class="d-flex gap-2">
                    <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&type=found&status=approved" 
                       class="btn btn-success" 
                       onclick="return confirm('Are you sure you want to approve this claim?')">
                        Approve Claim
                    </a>
                    <a href="update_claim_status.php?id=<?php echo $claim['claim_id']; ?>&type=found&status=rejected" 
                       class="btn btn-danger" 
                       onclick="return confirm('Are you sure you want to reject this claim?')">
                        Reject Claim
                    </a>
                </div>
                <?php if ($is_admin): ?>
                <div class="mt-2 text-muted">
                    <small>Admin Action</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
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
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'albumLabel': 'Image %1 of %2'
        });
    </script>
</body>
</html>
