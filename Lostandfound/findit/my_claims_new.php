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
    <?php include __DIR__ . '/navbar.php'; ?>
    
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
</body>
</html>
