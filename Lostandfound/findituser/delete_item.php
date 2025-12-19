<?php
session_start();
require_once 'findit_db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "You must be logged in to delete items.";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['item_id']) || !isset($_POST['item_type'])) {
        $_SESSION['error_message'] = "Invalid request. Item ID or type missing.";
        header("Location: browse.php");
        exit();
    }

    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $item_type = $_POST['item_type']; // 'lost' or 'found'
    $current_user_id = $_SESSION['user_id'];

    if (!$item_id) {
        $_SESSION['error_message'] = "Invalid item ID.";
        header("Location: browse.php");
        exit();
    }

    if ($item_type !== 'lost' && $item_type !== 'found') {
        $_SESSION['error_message'] = "Invalid item type.";
        header("Location: browse.php");
        exit();
    }

    // Determine table and column names based on item_type
    $table_name = ($item_type === 'lost') ? 'lost_item' : 'found_item';
    $id_column_name = ($item_type === 'lost') ? 'lost_item_id' : 'found_item_id';

    // Verify ownership before deleting
    $sql_verify = "SELECT user_id FROM {$table_name} WHERE {$id_column_name} = ?";
    $stmt_verify = $conn->prepare($sql_verify);
    if (!$stmt_verify) {
        $_SESSION['error_message'] = "Database error (verification prepare failed): " . $conn->error;
        header("Location: browse.php");
        exit();
    }
    $stmt_verify->bind_param("i", $item_id);
    $stmt_verify->execute();
    $result_verify = $stmt_verify->get_result();
    
    if ($result_verify->num_rows > 0) {
        $item_owner = $result_verify->fetch_assoc();
        if ((int)$item_owner['user_id'] !== (int)$current_user_id) {
            $_SESSION['error_message'] = "You do not have permission to delete this item.";
            header("Location: browse.php");
            $stmt_verify->close();
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Item not found or already deleted.";
        header("Location: browse.php");
        $stmt_verify->close();
        exit();
    }
    $stmt_verify->close();

    // Proceed with deletion
    $sql_delete = "DELETE FROM {$table_name} WHERE {$id_column_name} = ? AND user_id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    if (!$stmt_delete) {
        $_SESSION['error_message'] = "Database error (delete prepare failed): " . $conn->error;
        header("Location: browse.php");
        exit();
    }
    $stmt_delete->bind_param("ii", $item_id, $current_user_id);

    if ($stmt_delete->execute()) {
        if ($stmt_delete->affected_rows > 0) {
            $_SESSION['success_message'] = ucfirst($item_type) . " item deleted successfully.";
        } else {
            // This might happen if the item was deleted by another process between verification and deletion, 
            // or if the user_id didn't match (though verification should catch this)
            $_SESSION['error_message'] = "Could not delete the item. It might have been already deleted or ownership mismatch.";
        }
    } else {
        $_SESSION['error_message'] = "Error deleting item: " . $stmt_delete->error;
    }
    $stmt_delete->close();

} else {
    // If not a POST request, redirect
    $_SESSION['error_message'] = "Invalid request method.";
}

$conn->close();
header("Location: browse.php");
exit();
?> 