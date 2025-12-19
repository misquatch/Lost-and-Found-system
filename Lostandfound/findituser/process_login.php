<?php
require_once 'findit_db.php';

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Start transaction
        $conn->begin_transaction();

        // Validate required fields
        if (empty($_POST['email']) || empty($_POST['password'])) {
            throw new Exception("Email and password are required");
        }

        // Prepare statement to get user
        $sql = "SELECT user_id, user_name, email, user_password FROM USER WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        $stmt->bind_param("s", $_POST['email']);
        
        if (!$stmt->execute()) {
            throw new Exception("Error executing statement: " . $stmt->error);
        }

        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Invalid email or password");
        }

        $user = $result->fetch_assoc();

        // Verify password
        if (!password_verify($_POST['password'], $user['user_password'])) {
            throw new Exception("Invalid email or password");
        }

        // Create login record
        $login_sql = "INSERT INTO user_login (user_id) VALUES (?)";
        $login_stmt = $conn->prepare($login_sql);
        
        if (!$login_stmt) {
            throw new Exception("Error preparing login statement: " . $conn->error);
        }

        $login_stmt->bind_param("i", $user['user_id']);

        if (!$login_stmt->execute()) {
            throw new Exception("Error creating login record: " . $login_stmt->error);
        }

        // Commit transaction
        $conn->commit();

        // Start session and set user data
        session_start();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];
        $_SESSION['email'] = $user['email'];

        // Handle "Remember me" functionality
        if (isset($_POST['remember']) && $_POST['remember'] == 'on') {
            // Set cookie for 30 days
            setcookie('remember_user', $user['user_id'], time() + (86400 * 30), "/");
        }

        // Set success message and redirect
        $_SESSION['success_message'] = "Welcome back, " . $user['user_name'] . "!";
        header("Location: home.php");
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        // Log error
        error_log("Error in process_login.php: " . $e->getMessage());
        
        // Set error message and redirect back to login form
        session_start();
        $_SESSION['error_message'] = $e->getMessage();
        header("Location: login.php");
        exit();
    }
} else {
    // If not POST request, redirect to login form
    header("Location: login.php");
    exit();
}
?> 