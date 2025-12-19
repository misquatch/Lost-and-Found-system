<?php
session_start();
require_once 'findit_db.php';

echo "<h2>Session Debug Information</h2>";
echo "<pre>Session ID: " . session_id() . "</pre>";
echo "<pre>Session Data: ";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $query = "SELECT user_id, user_name, email FROM USER WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "<h3>Database User Information</h3>";
        echo "<pre>";
        print_r($user);
        echo "</pre>";
    } else {
        echo "<p>Error: User ID $user_id not found in database</p>";
    }
} else {
    echo "<p>No user is currently logged in.</p>";
}

echo "<h3>All Users in Database</h3>";
$all_users = $conn->query("SELECT user_id, user_name, email FROM USER ORDER BY user_id");
if ($all_users->num_rows > 0) {
    echo "<table class='table table-bordered'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th></tr>";
    while($row = $all_users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No users found in database.</p>";
}

// Add a logout link
echo "<div class='mt-4'>";
echo "<a href='logout.php' class='btn btn-danger'>Logout</a>";
echo " <a href='login.php' class='btn btn-secondary'>Login Page</a>";
echo "</div>";
?>

<!-- Add Bootstrap CSS for better formatting -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<div class='container mt-4'>
    <h1>User Session Check</h1>
    <?php include 'header.php'; ?>
    <div class='card mt-4'>
        <div class='card-body'>
            <h3>Session Information</h3>
            <p>Session ID: <?php echo session_id(); ?></p>
            <h4>Session Data:</h4>
            <pre><?php print_r($_SESSION); ?></pre>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <h4>Database Information for User ID: <?php echo $_SESSION['user_id']; ?></h4>
                <?php
                $user_query = "SELECT * FROM USER WHERE user_id = ?";
                $stmt = $conn->prepare($user_query);
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $user_result = $stmt->get_result();
                if ($user_result->num_rows > 0) {
                    $user = $user_result->fetch_assoc();
                    echo "<pre>";
                    print_r($user);
                    echo "</pre>";
                } else {
                    echo "<p class='text-danger'>No user found with ID: " . $_SESSION['user_id'] . "</p>";
                }
                ?>
            <?php else: ?>
                <p class='text-warning'>No user is currently logged in.</p>
            <?php endif; ?>
            
            <div class='mt-4'>
                <h4>Actions:</h4>
                <a href='logout.php' class='btn btn-danger'>Logout</a>
                <a href='login.php' class='btn btn-primary'>Login Page</a>
                <a href='messages.php' class='btn btn-secondary'>Messages</a>
            </div>
        </div>
    </div>
</div>
