<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: browse.php");
    exit();
}

$claim_id = isset($_POST['claim_id']) ? intval($_POST['claim_id']) : 0;
$status = isset($_POST['status']) ? $_POST['status'] : '';
$claim_type = isset($_POST['claim_type']) ? $_POST['claim_type'] : '';

if (!$claim_id || !in_array($status, ['approved', 'rejected']) || !in_array($claim_type, ['lost', 'found'])) {
    $_SESSION['error_message'] = "Invalid request parameters.";
    header("Location: browse.php");
    exit();
}

// Determine which table to use
$table_name = $claim_type . '_claim';

// First, verify the user has permission to update this claim
$query = "SELECT item_owner_user_id, status FROM $table_name WHERE claim_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $claim_id);
$stmt->execute();
$result = $stmt->get_result();
$claim = $result->fetch_assoc();
$stmt->close();

if (!$claim) {
    $_SESSION['error_message'] = "Claim not found.";
    header("Location: browse.php");
    exit();
}

// Check if user is the item owner
if ($_SESSION['user_id'] != $claim['item_owner_user_id']) {
    $_SESSION['error_message'] = "You don't have permission to update this claim.";
    header("Location: browse.php");
    exit();
}

// Check if claim is still pending
if ($claim['status'] !== 'pending') {
    $_SESSION['error_message'] = "This claim has already been processed.";
    header("Location: browse.php");
    exit();
}

// Update the claim status
$update_query = "UPDATE $table_name SET status = ? WHERE claim_id = ?";
$stmt = $conn->prepare($update_query);
$stmt->bind_param("si", $status, $claim_id);

if ($stmt->execute()) {
    // Get claim details including both users
    $claim_query = "SELECT claimer_user_id, item_owner_user_id, " . 
                  ($claim_type === 'lost' ? 'lost_item_id' : 'found_item_id') . " as item_id " .
                  "FROM $table_name WHERE claim_id = ?";
    $claim_stmt = $conn->prepare($claim_query);
    $claim_stmt->bind_param("i", $claim_id);
    $claim_stmt->execute();
    $claim_data = $claim_stmt->get_result()->fetch_assoc();
    $claim_stmt->close();
    
    if ($claim_data) {
        $claimer_id = $claim_data['claimer_user_id'];
        $owner_id = $claim_data['item_owner_user_id'];
        $item_id = $claim_data['item_id'];
        
        // Set message details based on status
        if ($status === 'approved') {
            $message_text = "Your claim has been approved! Please contact the item owner to arrange return.";
            $notification_title = "Claim Approved";
        } else {
            $message_text = "Your claim has been rejected. Contact support if you believe this is a mistake.";
            $notification_title = "Claim Rejected";
        }
        
        // Insert into notification table
        $notification_query = "INSERT INTO notification (
            user_id, 
            " . ($claim_type === 'lost' ? 'related_lost_claim_id' : 'related_found_claim_id') . ", 
            title, 
            message,
            created_at
        ) VALUES (?, ?, ?, ?, NOW())";
        
        $notification_stmt = $conn->prepare($notification_query);
        $notification_stmt->bind_param(
            "iiss", 
            $claimer_id,
            $claim_id,
            $notification_title,
            $message_text
        );
        $notification_stmt->execute();
        $notification_stmt->close();
        
        // Insert into messages table
        $message_query = "INSERT INTO messages (
            sender_id,
            receiver_id,
            " . ($claim_type === 'lost' ? 'lost_item_id' : 'found_item_id') . ",
            " . ($claim_type === 'lost' ? 'lost_claim_id' : 'found_claim_id') . ",
            message_text,
            created_at
        ) VALUES (?, ?, ?, ?, ?, NOW())";
        
        $message_stmt = $conn->prepare($message_query);
        $message_stmt->bind_param(
            "iiiis",
            $owner_id,                    // sender (item owner)
            $claimer_id,                   // receiver (claimer)
            $item_id,                      // item ID
            $claim_id,                     // claim ID
            $message_text                  // message
        );
        $message_stmt->execute();
        $message_stmt->close();
    }
    
    // If claim is approved, mark other claims for the same item as rejected
    if ($status === 'approved') {
        $reject_other_query = "UPDATE $table_name 
                             SET status = 'rejected' 
                             WHERE " . ($claim_type === 'lost' ? 'lost_item_id' : 'found_item_id') . " = 
                                 (SELECT " . ($claim_type === 'lost' ? 'lost_item_id' : 'found_item_id') . " 
                                  FROM $table_name 
                                  WHERE claim_id = ?)
                             AND claim_id != ?
                             AND status = 'pending'";
        
        $reject_stmt = $conn->prepare($reject_other_query);
        $reject_stmt->bind_param("ii", $claim_id, $claim_id);
        $reject_stmt->execute();
        $reject_stmt->close();
    }
    
    $_SESSION['success_message'] = "Claim has been " . $status . " successfully.";
} else {
    $_SESSION['error_message'] = "Error updating claim: " . $conn->error;
}

$stmt->close();
header("Location: " . ($claim_type === 'lost' ? 'view_lostclaim.php' : 'view_foundclaim.php') . "?id=" . $claim_id);
exit();
?>
