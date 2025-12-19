<?php
require_once 'findit_db.php';

// Number of recent items to show
define('RECENT_ITEMS_LIMIT', 10);

/**
 * Get recent lost and found items for notifications
 * @param int $limit Number of recent items to return
 * @return array Array containing recent lost and found items
 */
function getRecentItems($limit = 5) {
    global $conn;
    
    try {
        // Get recent lost items
        $lostItemsQuery = "SELECT 
                            'lost' as type,
                            lost_item_id as id,
                            description,
                            location_lost as location,
                            date_lost as date,
                            created_at
                          FROM lost_item 
                          ORDER BY created_at DESC 
                          LIMIT ?";
        
        $stmt = $conn->prepare($lostItemsQuery);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $lostItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Get recent found items
        $foundItemsQuery = "SELECT 
                            'found' as type,
                            found_item_id as id,
                            description,
                            location_found as location,
                            date_found as date,
                            created_at
                          FROM found_item 
                          ORDER BY created_at DESC 
                          LIMIT ?";
        
        $stmt = $conn->prepare($foundItemsQuery);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $foundItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Combine and sort by creation date
        $allItems = array_merge($lostItems, $foundItems);
        usort($allItems, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return array_slice($allItems, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in getRecentItems: " . $e->getMessage());
        return [];
    }
}

/**
 * Create a new notification
 * @param int $userId User ID to receive the notification
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $relatedType Type of related item ('lost_item', 'found_item', 'claim', 'message')
 * @param array $relatedIds Array of related IDs (lost_item_id, found_item_id, claim_id, message_id)
 * @param string $actionUrl URL for the notification action
 * @return bool True on success, false on failure
 */
function createNotification($userId, $title, $message, $relatedType, $relatedIds = [], $actionUrl = null) {
    global $conn;
    
    try {
        // Prepare the SQL statement
        $sql = "INSERT INTO notification (
            user_id, 
            title, 
            message, 
            related_type,
            related_lost_item_id,
            related_found_item_id,
            related_claim_id,
            related_message_id,
            action_url,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Failed to prepare notification query: " . $conn->error);
            return false;
        }
        
        // Set default values
        $lostItemId = $relatedIds['lost_item_id'] ?? null;
        $foundItemId = $relatedIds['found_item_id'] ?? null;
        $claimId = $relatedIds['claim_id'] ?? null;
        $messageId = $relatedIds['message_id'] ?? null;
        
        // Bind parameters
        $stmt->bind_param(
            'isssiiiss',
            $userId,
            $title,
            $message,
            $relatedType,
            $lostItemId,
            $foundItemId,
            $claimId,
            $messageId,
            $actionUrl
        );
        
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error in createNotification: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify all users about a new lost/found item
 * @param int $itemId ID of the item
 * @param string $itemType Type of item ('lost_item' or 'found_item')
 * @param int $excludeUserId User ID to exclude from notifications (usually the item owner)
 * @return bool True if notifications were sent successfully
 */
function notifyAllUsersAboutNewItem($itemId, $itemType, $excludeUserId = null) {
    global $conn;
    
    try {
        // Get item details for the notification
        $itemTable = $itemType === 'lost_item' ? 'lost_item' : 'found_item';
        $itemQuery = "SELECT user_id, description FROM $itemTable WHERE " . ($itemType === 'lost_item' ? 'lost' : 'found') . "_item_id = ?";
        $itemStmt = $conn->prepare($itemQuery);
        
        if (!$itemStmt) {
            error_log("Failed to prepare item query: " . $conn->error);
            return false;
        }
        
        $itemStmt->bind_param('i', $itemId);
        $itemStmt->execute();
        $itemResult = $itemStmt->get_result();
        
        if ($itemResult->num_rows === 0) {
            error_log("Item not found: $itemId");
            return false;
        }
        
        $itemData = $itemResult->fetch_assoc();
        $itemStmt->close();
        
        // Get all users except the item owner
        $userQuery = "SELECT user_id FROM USER WHERE user_id != ?";
        $userStmt = $conn->prepare($userQuery);
        if (!$userStmt) {
            error_log("Failed to prepare user query: " . $conn->error);
            return false;
        }
        
        $userIdToExclude = $excludeUserId ?? $itemData['user_id'];
        $userStmt->bind_param('i', $userIdToExclude);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        
        $success = true;
        while ($user = $userResult->fetch_assoc()) {
            $title = $itemType === 'lost_item' ? 'New Lost Item Reported' : 'New Found Item Reported';
            $message = 'A new ' . ($itemType === 'lost_item' ? 'lost' : 'found') . ' item has been reported: ' . 
                      substr($itemData['description'], 0, 100) . (strlen($itemData['description']) > 100 ? '...' : '');
            
            $relatedIds = [
                $itemType . '_id' => $itemId
            ];
            
            $actionUrl = 'view_item.php?type=' . ($itemType === 'lost_item' ? 'lost' : 'found') . '&id=' . $itemId;
            
            if (!createNotification($user['user_id'], $title, $message, $itemType, $relatedIds, $actionUrl)) {
                $success = false;
                error_log("Failed to create notification for user: " . $user['user_id']);
            }
        }
        
        $userStmt->close();
        return $success;
        
    } catch (Exception $e) {
        error_log("Error in notifyAllUsersAboutNewItem: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify user about a new claim on their item
 * @param int $claimId ID of the claim
 * @param string $claimType Type of claim ('lost' or 'found')
 * @return bool True on success, false on failure
 */
function notifyAboutNewClaim($claimId, $claimType) {
    global $conn;
    
    try {
        $table = $claimType . '_claim';
        $itemTable = $claimType . '_item';
        $itemIdField = $claimType . '_item_id';
        
        // Get claim details
        $query = "SELECT c.*, i.user_id as item_owner_id, i.description as item_description 
                 FROM $table c 
                 JOIN $itemTable i ON c.{$itemIdField} = i.{$itemIdField} 
                 WHERE c.claim_id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $claimId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("Claim not found: $claimId");
            return false;
        }
        
        $claim = $result->fetch_assoc();
        $stmt->close();
        
        // Prepare notification details
        $title = 'New ' . ucfirst($claimType) . ' Claim Received';
        $message = 'Someone has submitted a claim for your ' . $claimType . ' item: ' . 
                  substr($claim['item_description'], 0, 100) . (strlen($claim['item_description']) > 100 ? '...' : '');
        
        $relatedIds = [
            'claim_id' => $claimId,
            $claimType . '_item_id' => $claim[$itemIdField]
        ];
        
        $actionUrl = 'view_claim.php?type=' . $claimType . '&id=' . $claimId;
        
        // Send notification to item owner
        return createNotification(
            $claim['item_owner_id'],
            $title,
            $message,
            'claim',
            $relatedIds,
            $actionUrl
        );
        
    } catch (Exception $e) {
        error_log("Error in notifyAboutNewClaim: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify claimer about claim status update
 * @param int $claimId ID of the claim
 * @param string $claimType Type of claim ('lost' or 'found')
 * @param string $status New status of the claim
 * @return bool True on success, false on failure
 */
function notifyAboutClaimStatusUpdate($claimId, $claimType, $status) {
    global $conn;
    
    try {
        $table = $claimType . '_claim';
        $itemTable = $claimType . '_item';
        $itemIdField = $claimType . '_item_id';
        
        // Get claim details
        $query = "SELECT c.*, i.description as item_description 
                 FROM $table c 
                 JOIN $itemTable i ON c.{$itemIdField} = i.{$itemIdField} 
                 WHERE c.claim_id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $claimId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("Claim not found: $claimId");
            return false;
        }
        
        $claim = $result->fetch_assoc();
        $stmt->close();
        
        // Prepare notification details
        $statusText = ucfirst($status);
        $title = 'Claim Status Updated';
        $message = "Your claim for the " . $claimType . " item has been $statusText: " . 
                  substr($claim['item_description'], 0, 100) . (strlen($claim['item_description']) > 100 ? '...' : '');
        
        $relatedIds = [
            'claim_id' => $claimId,
            $claimType . '_item_id' => $claim[$itemIdField]
        ];
        
        $actionUrl = 'view_claim.php?type=' . $claimType . '&id=' . $claimId;
        
        // Send notification to claimer
        return createNotification(
            $claim['claimer_user_id'],
            $title,
            $message,
            'claim',
            $relatedIds,
            $actionUrl
        );
        
    } catch (Exception $e) {
        error_log("Error in notifyAboutClaimStatusUpdate: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user notifications
 * @param int $userId User ID to get notifications for
 * @param int $limit Maximum number of notifications to return
 * @param bool $unreadOnly Whether to return only unread notifications
 * @return array Array of notifications
 */
function getUserNotifications($userId, $limit = 10, $unreadOnly = false) {
    global $conn;
    
    try {
        $query = "SELECT * FROM notification 
                 WHERE user_id = ? " . 
                ($unreadOnly ? "AND is_read = 0 " : "") . 
                "ORDER BY created_at DESC 
                 LIMIT ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ii', $userId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $notifications = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return $notifications;
        
    } catch (Exception $e) {
        error_log("Error in getUserNotifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 * @param int $notificationId ID of the notification to mark as read
 * @param int $userId User ID for security verification
 * @return bool True on success, false on failure
 */
function markNotificationAsRead($notificationId, $userId) {
    global $conn;
    
    try {
        $query = "UPDATE notification 
                 SET is_read = 1, read_at = NOW() 
                 WHERE notification_id = ? AND user_id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ii', $notificationId, $userId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error in markNotificationAsRead: " . $e->getMessage());
        return false;
    }
}
?>
