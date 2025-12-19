<?php
require_once 'findit_db.php';

// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to report a lost item.";
    header("Location: login.php");
    exit();
}

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Start transaction
        $conn->begin_transaction();

        // Get the default status_id for lost items
        $status_query = "SELECT status_id FROM item_status WHERE applies_to = 'lost' LIMIT 1";
        $status_result = $conn->query($status_query);
        
        if (!$status_result || $status_result->num_rows === 0) {
            throw new Exception("No status found for lost items");
        }
        
        $status_row = $status_result->fetch_assoc();
        $status_id = $status_row['status_id'];

        // Handle image uploads
        $image_urls = [];
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = 'uploads/lost_items/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Process up to 3 images
            for ($i = 0; $i < min(count($_FILES['images']['name']), 3); $i++) {
                $file_name = $_FILES['images']['name'][$i];
                $file_tmp = $_FILES['images']['tmp_name'][$i];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                // Generate unique filename
                $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $new_file_name;
                
                // Check if file is an image
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array($file_ext, $allowed_types)) {
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $image_urls[] = $file_path;
                    }
                }
            }
        }

        // Validate required fields
        $required_fields = [
            'category_id' => 'Category',
            'description' => 'Description',
            'date_lost' => 'Date Lost',
            'time_lost' => 'Time Lost',
            'location_lost' => 'Location Lost',
            'contact_preference' => 'Contact Preference',
            'images' => 'Image'
        ];

        $missing_fields = [];
        foreach ($required_fields as $field => $label) {
            if ($field === 'images') {
                if (empty($_FILES['images']['name'][0])) {
                    $missing_fields[] = $label;
                }
            } else {
                if (empty($_POST[$field])) {
                    $missing_fields[] = $label;
                }
            }
        }

        // Validate date and time together
        if (!empty($_POST['date_lost']) && empty($_POST['time_lost'])) {
            $missing_fields[] = 'Time Lost';
        }
        if (empty($_POST['date_lost']) && !empty($_POST['time_lost'])) {
            $missing_fields[] = 'Date Lost';
        }

        if (!empty($missing_fields)) {
            $error_message = 'The following required fields are missing: ' . implode(', ', $missing_fields);
            throw new Exception($error_message);
        }

        // Prepare the SQL statement
        $sql = "INSERT INTO lost_item (
                    user_id, 
                    category_id, 
                    status_id, 
                    description, 
                    distinguishing_features, 
                    date_lost, 
                    time_lost, 
                    location_lost, 
                    contact_preference, 
                    image_urls
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        // Convert image_urls array to JSON
        $image_urls_json = !empty($image_urls) ? json_encode($image_urls) : null;
        
        // Bind parameters
        $stmt->bind_param(
            "iiisssssss",
            $_SESSION['user_id'],
            $_POST['category_id'],
            $status_id,
            $_POST['description'],
            $_POST['distinguishing_features'],
            $_POST['date_lost'],
            $_POST['time_lost'],
            $_POST['location_lost'],
            $_POST['contact_preference'],
            $image_urls_json
        );

        // Execute the statement
        if (!$stmt->execute()) {
            throw new Exception("Error executing statement: " . $stmt->error);
        }

        // Get the ID of the inserted record
        $lost_item_id = $conn->insert_id;

        // Commit transaction
        $conn->commit();
        
        // Send notification to all users about the new lost item
        require_once 'notification_functions.php';
        
        // Create notification for the user who reported the item
        $title = 'Lost Item Reported';
        $message = 'You have successfully reported a lost item: ' . 
                  substr($_POST['description'], 0, 100) . (strlen($_POST['description']) > 100 ? '...' : '');
        $relatedIds = [
            'lost_item_id' => $lost_item_id
        ];
        $actionUrl = 'view_item.php?type=lost&id=' . $lost_item_id;
        
        createNotification(
            $_SESSION['user_id'],
            $title,
            $message,
            'lost_item',
            $relatedIds,
            $actionUrl
        );
        
        // Notify all other users about the new lost item
        notifyAllUsersAboutNewItem($lost_item_id, 'lost_item', $_SESSION['user_id']);

        // Set success message
        $_SESSION['success_message'] = "Your lost item has been reported successfully!";
        
        // Redirect to browse page
        header("Location: browse.php");
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        // Log error
        error_log("Error in process_lost.php: " . $e->getMessage());
        
        // Set error message and redirect back to form
        $_SESSION['error_message'] = "An error occurred while submitting your report: " . $e->getMessage();
        header("Location: report_lost.php");
        exit();
    }
} else {
    // If not POST request, redirect to report form
    header("Location: report_lost.php");
    exit();
}
?> 