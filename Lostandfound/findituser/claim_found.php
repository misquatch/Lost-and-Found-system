<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to claim an item.";
    header("Location: login.php");
    exit();
}

// Determine claim context
$lost_item_id = isset($_GET['lost_item_id']) ? intval($_GET['lost_item_id']) : null;
$found_item_id = isset($_GET['found_item_id']) ? intval($_GET['found_item_id']) : null;

if ((!$lost_item_id && !$found_item_id) || ($lost_item_id && $found_item_id)) {
    die('Invalid claim request.');
}

// Fetch item and owner info
global $conn;
if ($lost_item_id) {
    $item_query = "SELECT l.lost_item_id, l.user_id AS owner_id, u.user_name, 'lost_to_found' AS claim_type FROM lost_item l INNER JOIN USER u ON l.user_id = u.user_id WHERE l.lost_item_id = ?";
    $stmt = $conn->prepare($item_query);
    $stmt->bind_param("i", $lost_item_id);
} else {
    $item_query = "SELECT f.found_item_id, f.user_id AS owner_id, u.user_name, 'found_to_lost' AS claim_type FROM found_item f INNER JOIN USER u ON f.user_id = u.user_id WHERE f.found_item_id = ?";
    $stmt = $conn->prepare($item_query);
    $stmt->bind_param("i", $found_item_id);
}
$stmt->execute();
$stmt->bind_result($item_id, $item_owner_user_id, $item_owner_name, $claim_type);
$stmt->fetch();
$stmt->close();

if (!$item_id) {
    die('Item not found.');
}
if ($item_owner_user_id == $_SESSION['user_id']) {
    die('You cannot claim your own item.');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = '';
    
    // Validate description
    $description = trim($_POST['description'] ?? '');
    if (empty($description)) {
        $error = 'Description is required.';
    }
    
    // Validate proof images
    if (empty($_FILES['proof_images']['name'][0])) {
        $error = 'At least one proof image is required.';
    } else {
        $proof_image_urls = [];
        $upload_dir = '../findit/uploads/claim_proofs/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $proof_count = 0;
        for ($i = 0; $i < min(count($_FILES['proof_images']['name']), 3); $i++) {
            $file_name = $_FILES['proof_images']['name'][$i];
            $file_tmp = $_FILES['proof_images']['tmp_name'][$i];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_types)) {
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $proof_image_urls[] = $file_path;
                    $proof_count++;
                }
            }
        }
        
        if ($proof_count === 0) {
            $error = 'Failed to upload any proof images. Please try again.';
        }
    }
    
    // Validate ID documents
    if (empty($_FILES['id_documents']['name'][0])) {
        $error = 'At least one ID document is required.';
    } else {
        $id_document_urls = [];
        $id_upload_dir = '../findit/uploads/claimers_document/';
        if (!file_exists($id_upload_dir)) {
            mkdir($id_upload_dir, 0777, true);
        }
        
        $doc_count = 0;
        for ($i = 0; $i < min(count($_FILES['id_documents']['name']), 4); $i++) {
            $file_name = $_FILES['id_documents']['name'][$i];
            $file_tmp = $_FILES['id_documents']['tmp_name'][$i];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
            $file_path = $id_upload_dir . $new_file_name;
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            
            if (in_array($file_ext, $allowed_types)) {
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $id_document_urls[] = $file_path;
                    $doc_count++;
                }
            }
        }
        
        if ($doc_count === 0) {
            $error = 'Failed to upload any ID documents. Please try again.';
        }
    }
    
    if ($error) {
        $error = $error;
    } else {
        $proof_image_urls_json = json_encode($proof_image_urls);
        $id_document_urls_json = json_encode($id_document_urls);
        
        // Insert into found_claim table
        $sql = "INSERT INTO found_claim (
                    claimer_user_id, 
                    found_item_id, 
                    item_owner_user_id, 
                    description, 
                    proof_image_urls, 
                    claimer_id_documents, 
                    found_item_image_urls,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
                
        $stmt = $conn->prepare($sql);
        $claimer_user_id = $_SESSION['user_id'];
        
        // Get the found item's images for reference
        $found_item_images = [];
        if ($found_item_id) {
            $img_query = "SELECT image_urls FROM found_item WHERE found_item_id = ?";
            $img_stmt = $conn->prepare($img_query);
            $img_stmt->bind_param("i", $found_item_id);
            $img_stmt->execute();
            $img_result = $img_stmt->get_result();
            if ($img_row = $img_result->fetch_assoc()) {
                $found_item_images = json_decode($img_row['image_urls'] ?? '[]', true);
            }
            $img_stmt->close();
        }
        $found_item_images_json = json_encode($found_item_images);
        
        $stmt->bind_param(
            "iiissss",
            $claimer_user_id,
            $found_item_id,
            $item_owner_user_id,
            $description,
            $proof_image_urls_json,
            $id_document_urls_json,
            $found_item_images_json
        );
        
        if ($stmt->execute()) {
            // Send notification to item owner
            $notification_message = "Someone has claimed your found item";
            $notification_query = "INSERT INTO notification (user_id, related_found_item_id, title, message) VALUES (?, ?, 'New Claim on Your Found Item', ?)";
            $notification_stmt = $conn->prepare($notification_query);
            $notification_stmt->bind_param("iis", $item_owner_user_id, $found_item_id, $notification_message);
            $notification_stmt->execute();
            $notification_stmt->close();
            
            $_SESSION['success_message'] = "Your claim has been submitted and is pending review.";
            header("Location: browse.php");
            exit();
        } else {
            $error = "Error submitting claim: " . $stmt->error;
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
    <title>Claim Item - FindIt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .form-container { max-width: 600px; margin: 2rem auto; padding: 2rem; box-shadow: 0 0 10px rgba(0,0,0,0.1); border-radius: 10px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2c3e50; padding: 1rem 2rem;">
        <div class="container">
            <a class="navbar-brand" href="home.php">FindIt</a>
        </div>
    </nav>
    <div class="container">
        <div class="form-container">
            <h2 class="mb-4">Claim This Item</h2>
            <p>Item owner: <strong><?php echo htmlspecialchars($item_owner_name); ?></strong></p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="description" class="form-label">Why do you believe this item is yours?</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="proof_images" class="form-label">Upload Proof Images</label>
                    <input type="file" class="form-control" id="proof_images" name="proof_images[]" accept="image/*" multiple>
                </div>
                <div class="mb-3">
                    <label class="form-label">Upload ID Documents (e.g. Citizenship, Driving License, Voter ID, Passport)</label>
                    <input type="file" class="form-control mb-1" name="id_documents[]" accept="image/*,application/pdf" multiple required>
                </div>
                <button type="submit" class="btn btn-primary">Submit Claim</button>
                <a href="browse.php" class="btn btn-secondary ms-2">Cancel</a>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
