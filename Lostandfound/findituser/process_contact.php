<?php
session_start();
header('Content-Type: application/json'); // Set the content type to JSON

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Basic validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit();
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit();
    }
    
    // Connect to database (assuming findit_db.php sets up $conn)
    require_once 'findit_db.php';
    
    try {
        // Store the message in the database
        // Using mysqli prepared statements for consistency with other files
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) 
                                VALUES (?, ?, ?, ?, NOW())");
        
        $stmt->bind_param('ssss', $name, $email, $subject, $message);
        
        $stmt->execute();
        
        // Optionally, send an email notification to admin
        // ... (email code can remain here) ...

        echo json_encode(['status' => 'success', 'message' => 'Thank you for your message! We will get back to you soon.']);
        
    } catch(Exception $e) {
        // Log the error for troubleshooting
        error_log("Contact form error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Sorry, there was an error sending your message. Please try again later.']);
    }
    
    exit();

} else {
    // If someone tries to access this file directly
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}
?>
