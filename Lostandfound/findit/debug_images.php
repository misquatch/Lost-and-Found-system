<?php
require_once 'findit_db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Please log in first");
}

echo "<h1>Debug Image Paths</h1>";

// Debug lost items
$query = "SELECT image_urls FROM lost_item";
$result = $conn->query($query);
echo "<h2>Lost Items</h2>";
while ($row = $result->fetch_assoc()) {
    $images = json_decode($row['image_urls'], true);
    echo "<pre>";
    print_r($images);
    echo "</pre>";
}

// Debug found items
$query = "SELECT image_urls FROM found_item";
$result = $conn->query($query);
echo "<h2>Found Items</h2>";
while ($row = $result->fetch_assoc()) {
    $images = json_decode($row['image_urls'], true);
    echo "<pre>";
    print_r($images);
    echo "</pre>";
}
?>
