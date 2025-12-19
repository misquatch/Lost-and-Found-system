<?php
require_once 'findit_db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please log in to perform this action.";
    header("Location: login.php");
    exit();
}

// Check if the request is a GET request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: my_claims.php");
    exit();
}

// Get data from query string
$claim_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$claim_type = isset($_GET['type']) ? trim($_GET['type']) : ''; // 'lost' or 'found'

// Validate input
if (!$claim_id || !in_array($status, ['approved', 'rejected']) || !in_array($claim_type, ['lost', 'found'])) {
    $_SESSION['error_message'] = "Invalid request parameters.";
    header("Location: my_claims.php");
    exit();
}

$action = ($status === 'approved') ? 'approve' : 'reject';

try {
    // Start transaction
    $conn->begin_transaction();

        // 1. Get claim details based on claim type
    if ($claim_type === 'found') {
        $query = "SELECT fc.*, fi.found_item_id, fi.user_id as item_owner_id 
                FROM found_claim fc 
                JOIN found_item fi ON fc.found_item_id = fi.found_item_id 
                WHERE fc.claim_id = ? AND fc.status = 'pending'";
    } else {
        $query = "SELECT lc.*, li.lost_item_id, li.user_id as item_owner_id 
                FROM lost_claim lc 
                JOIN lost_item li ON lc.lost_item_id = li.lost_item_id 
                WHERE lc.claim_id = ? AND lc.status = 'pending'";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $claim_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $claim = $result->fetch_assoc();
    $stmt->close();

    if (!$claim) {
        throw new Exception("Claim not found or already processed.");
    }

    // Check if current user is the item owner or an admin
    $is_admin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    if ($_SESSION['user_id'] != $claim['item_owner_id'] && !$is_admin) {
        throw new Exception("You don't have permission to process this claim.");
    }

    // 2. Update claim status
    $update_query = $claim_type === 'found' 
        ? "UPDATE found_claim SET status = ? WHERE claim_id = ?"
        : "UPDATE lost_claim SET status = ? WHERE claim_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("si", $status, $claim_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update claim status.");
    }
    $stmt->close();

    // 3. Prepare message text based on action
    $message_text = ($action === 'approve')
        ? "Your claim for the lost item has been approved! Please contact the item owner to arrange return."
        : "Your claim for the lost item has been rejected. If you believe this is a mistake, please contact support.";

    // 4. Insert into messages table
    $message_query = "INSERT INTO messages (
        sender_id,
        receiver_id,"
        . ($claim_type === 'found' ? "\n        found_item_id,\n        found_claim_id," : "\n        lost_item_id,\n        lost_claim_id,")
        . "\n        message_text\n    ) VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($message_query);
    $stmt->bind_param(
        "iiiis",
        $claim['item_owner_id'],  // sender (item owner)
        $claim['claimer_user_id'], // receiver (claimer)
        $claim[$claim_type . '_item_id'], // item_id (either lost_item_id or found_item_id)
        $claim_id,                 // claim_id
        $message_text              // message
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to send message to claimer.");
    }
    $stmt->close();

    // 5. If approved, reject all other pending claims for this item
    if ($action === 'approve') {
        $reject_query = $claim_type === 'found'
            ? "UPDATE found_claim 
              SET status = 'rejected' 
              WHERE found_item_id = ? 
              AND claim_id != ? 
              AND status = 'pending'"
            : "UPDATE lost_claim 
              SET status = 'rejected' 
              WHERE lost_item_id = ? 
              AND claim_id != ? 
              AND status = 'pending'";
        
        $stmt = $conn->prepare($reject_query);
        $item_id = $claim_type === 'found' ? $claim['found_item_id'] : $claim['lost_item_id'];
        $stmt->bind_param("ii", $item_id, $claim_id);
        $stmt->execute();
        $stmt->close();
    }

    // Commit transaction
    $conn->commit();
    
    $_SESSION['success_message'] = "Claim has been " . $status . " successfully. Message has been sent to the claimer.";
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($conn)) {
        $conn->rollback();
    }
    $_SESSION['error_message'] = "Error: " . $e->getMessage();
}

// Redirect back to my_claims.php
header("Location: my_claims.php");
exit();
?>
