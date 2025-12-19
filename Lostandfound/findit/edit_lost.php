<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "findit";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success = false;
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lost_item_id'])) {
    $lost_item_id = intval($_POST['lost_item_id']);
    $description = $conn->real_escape_string($_POST['description']);
    $distinguishing_features = $conn->real_escape_string($_POST['distinguishing_features']);
    $date_lost = $conn->real_escape_string($_POST['date_lost']);
    $time_lost = $conn->real_escape_string($_POST['time_lost']);
    $location_lost = $conn->real_escape_string($_POST['location_lost']);
    $contact_preference = $conn->real_escape_string($_POST['contact_preference']);

    $sql = "UPDATE lost_item SET description='$description', distinguishing_features='$distinguishing_features', date_lost='$date_lost', time_lost='$time_lost', location_lost='$location_lost', contact_preference='$contact_preference' WHERE lost_item_id=$lost_item_id";
    if ($conn->query($sql)) {
        $success = true;
        header('Location: view_lost.php');
        exit();
    } else {
        $error = true;
    }
}

// Fetch the lost item to edit
$lost_item = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM lost_item WHERE lost_item_id = $id");
    if ($result && $result->num_rows > 0) {
        $lost_item = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lost Item</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f6fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c3e50;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 30px 40px;
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
        }
        form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        form input, form select, form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }
        form button {
            background-color: #3498db;
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        form button:hover {
            background-color: #217dbb;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #3498db;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .msg {
            text-align: center;
            margin-bottom: 20px;
            color: green;
        }
        .error {
            text-align: center;
            margin-bottom: 20px;
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="view_lost.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Lost Items</a>
        <h2>Edit Lost Item</h2>
        <?php if ($error): ?>
            <div class="error">Error updating item. Please try again.</div>
        <?php endif; ?>
        <?php if ($lost_item): ?>
        <form method="post">
            <input type="hidden" name="lost_item_id" value="<?php echo htmlspecialchars($lost_item['lost_item_id']); ?>">
            <label>Description</label>
            <textarea name="description" required><?php echo htmlspecialchars($lost_item['description']); ?></textarea>
            <label>Distinguishing Features</label>
            <textarea name="distinguishing_features"><?php echo htmlspecialchars($lost_item['distinguishing_features']); ?></textarea>
            <label>Date Lost</label>
            <input type="date" name="date_lost" value="<?php echo htmlspecialchars($lost_item['date_lost']); ?>" required>
            <label>Time Lost</label>
            <input type="time" name="time_lost" value="<?php echo htmlspecialchars($lost_item['time_lost']); ?>">
            <label>Location Lost</label>
            <input type="text" name="location_lost" value="<?php echo htmlspecialchars($lost_item['location_lost']); ?>" required>
            <label>Contact Preference</label>
            <select name="contact_preference" required>
                <option value="email" <?php if($lost_item['contact_preference']==='email') echo 'selected'; ?>>Email</option>
                <option value="phone" <?php if($lost_item['contact_preference']==='phone') echo 'selected'; ?>>Phone</option>
                <option value="both" <?php if($lost_item['contact_preference']==='both') echo 'selected'; ?>>Both</option>
            </select>
            <button type="submit">Update Item</button>
        </form>
        <?php else: ?>
            <div class="error">Item not found.</div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php if (isset($result) && $result) $result->free(); $conn->close(); ?> 