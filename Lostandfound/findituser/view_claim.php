<?php
require_once 'findit_db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$claim_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$claim_type = isset($_GET['type']) ? $_GET['type'] : ''; // 'lost' or 'found'
$claim_data = null;
$item_data = null;
$claimer_data = null;
$owner_data = null;
$error = '';

// Validate claim type
if (!in_array($claim_type, ['lost', 'found'])) {
    $error = 'Invalid claim type specified.';
} else {
    // Prepare the appropriate query based on claim type
    if ($claim_type === 'found') {
        $query = "SELECT 
                    fc.*,
                    fi.description as item_description,
                    fi.location_found as item_location,
                    fi.date_found as item_date,
                    cu.user_name as claimer_name,
                    cu.email as claimer_email,
                    cu.phone_number as claimer_phone,
                    ou.user_name as owner_name,
                    ou.email as owner_email,
                    ou.phone_number as owner_phone
                  FROM found_claim fc
                  JOIN found_item fi ON fc.found_item_id = fi.found_item_id
                  JOIN USER cu ON fc.claimer_user_id = cu.user_id
                  JOIN USER ou ON fc.item_owner_user_id = ou.user_id
                  WHERE fc.claim_id = ?";
    } else {
        $query = "SELECT 
                    lc.*,
                    li.description as item_description,
                    li.location_lost as item_location,
                    li.date_lost as item_date,
                    cu.user_name as claimer_name,
                    cu.email as claimer_email,
                    cu.phone_number as claimer_phone,
                    ou.user_name as owner_name,
                    ou.email as owner_email,
                    ou.phone_number as owner_phone
                  FROM lost_claim lc
                  JOIN lost_item li ON lc.lost_item_id = li.lost_item_id
                  JOIN USER cu ON lc.claimer_user_id = cu.user_id
                  JOIN USER ou ON lc.item_owner_user_id = ou.user_id
                  WHERE lc.claim_id = ?";
    }

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $claim_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $claim_data = $result->fetch_assoc();
        
        // Get the item images based on claim type
        $item_images = [];
        if ($claim_type === 'found') {
            $item_images = json_decode($claim_data['found_item_image_urls'] ?? '[]', true);
        } else {
            $item_images = json_decode($claim_data['lost_item_image_urls'] ?? '[]', true);
        }
        
        // Get proof images
        $proof_images = json_decode($claim_data['proof_image_urls'] ?? '[]', true);
        
        // Get ID documents if they exist
        $id_documents = json_decode($claim_data['claimer_id_documents'] ?? '[]', true);
                } else {
        $error = 'Claim not found.';
    }
                $stmt->close();
}

// Handle status update if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'] ?? '';
    $valid_statuses = ['pending', 'approved', 'rejected', 'cancelled', 'completed'];
    
    if (in_array($new_status, $valid_statuses)) {
        $table = ($claim_type === 'found') ? 'found_claim' : 'lost_claim';
        $update_query = "UPDATE $table SET status = ? WHERE claim_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('si', $new_status, $claim_id);
        
        if ($stmt->execute()) {
            // Refresh the page to show updated status
            header("Location: view_claim.php?type=$claim_type&id=$claim_id&updated=1");
        exit();
        } else {
            $error = "Failed to update status: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Claim - FindIt</title>
    <link href="[https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"](https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css") rel="stylesheet">
    <link rel="stylesheet" href="[https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">](https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">)
    <style>
        .claim-details { background-color: #f8f9fa; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .status-badge { font-size: 0.9rem; padding: 6px 12px; border-radius: 15px; }
        .gallery { display: flex; flex-wrap: wrap; gap: 10px; margin: 15px 0; }
        .gallery img { width: 120px; height: 120px; object-fit: cover; border-radius: 6px; cursor: pointer; }
        .document-list { list-style: none; padding: 0; }
        .document-list li { margin-bottom: 8px; }
        .document-list a { display: flex; align-items: center; }
        .document-list i { margin-right: 8px; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-5">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <?php elseif ($claim_data): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Claim #<?php echo $claim_id; ?> - <?php echo ucfirst($claim_type); ?> Item</h2>
                <span class="badge bg-<?php 
                    echo match($claim_data['status']) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'secondary',
                        'completed' => 'info',
                        default => 'warning'
                    };
                ?> status-badge"><?php echo ucfirst($claim_data['status']); ?></span>
            </div>
            
            <div class="row">
                <!-- Left Column -->
                <div class="col-md-8">
                    <!-- Item Details -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Item Details</h5>
                        </div>
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($claim_data['item_description']); ?></h5>
                            <p class="mb-1"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($claim_data['item_location']); ?></p>
                            <p class="mb-1"><i class="far fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($claim_data['item_date'])); ?></p>
                            
                            <?php if (!empty($item_images)): ?>
                                <h6 class="mt-3">Item Images:</h6>
                                <div class="gallery">
                                    <?php foreach ($item_images as $image): ?>
                                        <a href="<?php echo htmlspecialchars($image); ?>" data-lightbox="item-images">
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Item image" class="img-thumbnail">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Claim Details -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Claim Details</h5>
                        </div>
                        <div class="card-body">
                            <p><?php echo nl2br(htmlspecialchars($claim_data['description'])); ?></p>
                            <p class="text-muted"><small>Claim submitted on: <?php echo date('M d, Y \a\t h:i A', strtotime($claim_data['created_at'])); ?></small></p>
                            
                            <?php if (!empty($proof_images)): ?>
                                <h6 class="mt-3">Proof Images:</h6>
                                <div class="gallery">
                                    <?php foreach ($proof_images as $image): ?>
                                        <a href="<?php echo htmlspecialchars($image); ?>" data-lightbox="proof-images">
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Proof image" class="img-thumbnail">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column -->
                <div class="col-md-4">
                    <!-- Claimer Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Claimer Information</h5>
                        </div>
                        <div class="card-body">
                            <h6><?php echo htmlspecialchars($claim_data['claimer_name']); ?></h6>
                            <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($claim_data['claimer_email']); ?></p>
                            <?php if ($claim_data['claimer_phone']): ?>
                                <p class="mb-1"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($claim_data['claimer_phone']); ?></p>
                            <?php endif; ?>
                            
                            <?php if (!empty($id_documents)): ?>
                                <h6 class="mt-3">ID Documents:</h6>
                                <ul class="document-list">
                                    <?php foreach ($id_documents as $doc): 
                                        $ext = pathinfo($doc, PATHINFO_EXTENSION);
                                        $icon = ($ext === 'pdf') ? 'file-pdf' : 'file-image';
                                    ?>
                                    <li>
                                        <a href="<?php echo htmlspecialchars($doc); ?>" target="_blank">
                                            <i class="fas fa-<?php echo $icon; ?>"></i>
                                            <?php echo basename($doc); ?>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Owner Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Owner Information</h5>
                        </div>
                        <div class="card-body">
                            <h6><?php echo htmlspecialchars($claim_data['owner_name']); ?></h6>
                            <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($claim_data['owner_email']); ?></p>
                            <?php if ($claim_data['owner_phone']): ?>
                                <p class="mb-1"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($claim_data['owner_phone']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Status Update Form (if admin or owner/claimer) -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Update Claim Status</h5>
                                    </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Change Status</label>
                                    <select name="status" id="status" class="form-select">
                                        <?php
                                        $statuses = ['pending', 'approved', 'rejected', 'cancelled', 'completed'];
                                        foreach ($statuses as $status) {
                                            $selected = ($claim_data['status'] === $status) ? 'selected' : '';
                                            echo "<option value=\"$status\" $selected>" . ucfirst($status) . "</option>";
                                        }
                                        ?>
                                    </select>
                                    </div>
                                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                </form>
                            </div>
        </div>
        </div>
    </div>
            <a href="dashboard.php" class="btn btn-secondary mt-4">Back to Dashboard</a>
        <?php endif; ?>
    </div>

    <!-- JS dependencies for lightbox and icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js" crossorigin="anonymous"></script>
</body>
</html>