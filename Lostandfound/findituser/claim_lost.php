<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to claim an item.";
    header("Location: login.php");
    exit();
}

// Only allow lost_item_id
$lost_item_id = isset($_GET['lost_item_id']) ? intval($_GET['lost_item_id']) : null;
if (!$lost_item_id) {
    die('Invalid claim request.');
}

// Fetch item and owner info
global $conn;
$item_query = "SELECT l.lost_item_id, l.user_id AS owner_id, u.user_name FROM lost_item l INNER JOIN USER u ON l.user_id = u.user_id WHERE l.lost_item_id = ?";
$stmt = $conn->prepare($item_query);
$stmt->bind_param("i", $lost_item_id);
$stmt->execute();
$stmt->bind_result($item_id, $item_owner_user_id, $item_owner_name);
$stmt->fetch();
$stmt->close();

if (!$item_id) {
    die('Item not found.');
}
if ($item_owner_user_id == $_SESSION['user_id']) {
    die('You cannot claim your own item.');
}
$claim_type = 'lost_to_found';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');
    $error = '';
    if (empty($description)) {
        $error = 'How did you find the item? is required.';
    }
    if (empty($_FILES['proof_images']['name'][0])) {
        $error = ($error ? $error . ' ' : '') . 'At least one proof image is required.';
    }
    if (!$error) {
        // Handle proof images
        $proof_image_urls = [];
        if (!empty($_FILES['proof_images']['name'][0])) {
            $upload_dir = '../findit/uploads/claim_proofs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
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
                    }
                }
            }
        }
        $proof_image_urls_json = !empty($proof_image_urls) ? json_encode($proof_image_urls) : '[]';
        
        // Get the lost item's images for reference
        $lost_item_images = [];
        $img_query = "SELECT image_urls FROM lost_item WHERE lost_item_id = ?";
        $img_stmt = $conn->prepare($img_query);
        $img_stmt->bind_param("i", $lost_item_id);
        $img_stmt->execute();
        $img_result = $img_stmt->get_result();
        if ($img_row = $img_result->fetch_assoc()) {
            $lost_item_images = json_decode($img_row['image_urls'] ?? '[]', true);
        }
        $img_stmt->close();
        $lost_item_images_json = json_encode($lost_item_images);
        
        // Insert into lost_claim table
        $sql = "INSERT INTO lost_claim (
                    claimer_user_id, 
                    lost_item_id, 
                    item_owner_user_id, 
                    description, 
                    proof_image_urls, 
                    lost_item_image_urls,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending')";
                
        $stmt = $conn->prepare($sql);
        $claimer_user_id = $_SESSION['user_id'];
        
        $stmt->bind_param(
            "iiisss",
            $claimer_user_id,
            $lost_item_id,
            $item_owner_user_id,
            $description,
            $proof_image_urls_json,
            $lost_item_images_json
        );
        
        if ($stmt->execute()) {
            // Send notification to item owner
            $notification_message = "Someone has claimed to have found your lost item";
            $notification_query = "INSERT INTO notification (user_id, related_lost_item_id, title, message) VALUES (?, ?, 'New Claim on Your Lost Item', ?)";
            $notification_stmt = $conn->prepare($notification_query);
            $notification_stmt->bind_param("iis", $item_owner_user_id, $lost_item_id, $notification_message);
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
    <title>Claim Lost Item - FindIt</title>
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
            <h2 class="mb-4">Report to the Owner</h2>
            <p>Item owner: <strong><?php echo htmlspecialchars($item_owner_name); ?></strong></p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="description" class="form-label">How did you find the item?</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="proof_images" class="form-label">Upload Proof Images</label>
                    <input type="file" class="form-control" id="proof_images" name="proof_images[]" accept="image/*" multiple required>
                </div>
                <button type="submit" class="btn btn-primary">Report</button>
                <a href="browse.php" class="btn btn-secondary ms-2">Cancel</a>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.querySelector('form').addEventListener('submit', function(event) {
        const desc = document.getElementById('description');
        const proofInput = document.getElementById('proof_images');
        let missing = [];
        if (!desc.value.trim()) missing.push('How did you find the item?');
        if (proofInput.files.length === 0) missing.push('Proof Images');
        if (missing.length > 0) {
            alert('Please fill in the following required fields: ' + missing.join(', '));
            if (!desc.value.trim()) desc.focus();
            event.preventDefault();
        }
    });
    </script>
</body>
</html>