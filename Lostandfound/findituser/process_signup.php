<?php
session_start(); // Ensure session is started at the very top
require_once 'findit_db.php';

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Start transaction
        $conn->begin_transaction();

        // Validate required fields
        $required_fields = ['user_name', 'email', 'user_password', 'confirm_password'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Required field missing: " . $field);
            }
        }

        // Validate password match
        if ($_POST['user_password'] !== $_POST['confirm_password']) {
            throw new Exception("Passwords do not match");
        }

        // Validate password strength
        $password = $_POST['user_password'];
        if (strlen($password) < 8 ||
            !preg_match("/[A-Z]/", $password) ||
            !preg_match("/[a-z]/", $password) ||
            !preg_match("/[0-9]/", $password) ||
            !preg_match("/[!@#$%^&*()\-_=+{};:,<.>]/", $password)) {
            throw new Exception("Password does not meet the requirements");
        }

        // Check if email already exists
        $email_check = $conn->prepare("SELECT user_id FROM USER WHERE email = ?");
        $email_check->bind_param("s", $_POST['email']);
        $email_check->execute();
        $result = $email_check->get_result();
        
        if ($result->num_rows > 0) {
            throw new Exception("Email address already registered");
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $user_sql = "INSERT INTO USER (
                        user_name,
                        email,
                        phone_number,
                        address,
                        user_password
                    ) VALUES (?, ?, ?, ?, ?)";

        $user_stmt = $conn->prepare($user_sql);
        
        if (!$user_stmt) {
            throw new Exception("Error preparing user statement: " . $conn->error);
        }

        $user_stmt->bind_param(
            "sssss",
            $_POST['user_name'],
            $_POST['email'],
            $_POST['phone_number'],
            $_POST['address'],
            $hashed_password
        );

        if (!$user_stmt->execute()) {
            throw new Exception("Error creating user account: " . $user_stmt->error);
        }

        // Get the new user's ID
        $user_id = $conn->insert_id;

        // Create initial login record
        $login_sql = "INSERT INTO user_login (user_id) VALUES (?)";
        $login_stmt = $conn->prepare($login_sql);
        
        if (!$login_stmt) {
            throw new Exception("Error preparing login statement: " . $conn->error);
        }

        $login_stmt->bind_param("i", $user_id);

        if (!$login_stmt->execute()) {
            throw new Exception("Error creating login record: " . $login_stmt->error);
        }

        // Commit transaction
        $conn->commit();

        // User data is already set in session if needed by home.php, but for login, we just need a success message.
        // $_SESSION['user_id'] = $user_id; 
        // $_SESSION['user_name'] = $_POST['user_name'];
        // $_SESSION['email'] = $_POST['email'];

        // Set success message and redirect to login page
        $_SESSION['success_message'] = "User created successfully.";
        header("Location: login.php");
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        // Log error
        error_log("Error in process_signup.php: " . $e->getMessage());
        
        // Set error message and redirect back to signup form
        // session_start(); // Session already started at the top
        $_SESSION['error_message'] = $e->getMessage();
        header("Location: signup.php");
        exit();
    }
} else {
    // If not POST request, redirect to signup form
    header("Location: signup.php");
    exit();
}
?> 