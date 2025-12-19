<?php
// findit_db.php

// Database connection settings
$servername = "localhost";
$username = "root"; // Update if necessary
$password = "";     // Update if necessary
$dbname = "findit";

// Create a connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection and handle error
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set charset to avoid encoding issues
$conn->set_charset("utf8mb4");
?>
