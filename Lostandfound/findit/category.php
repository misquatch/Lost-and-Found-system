<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "findit";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
$err = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($category_name === '') {
        $err = 'Category name is required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO category (category_name, description) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param('ss', $category_name, $description);
            if ($stmt->execute()) {
                $success = 'Category added successfully!';
            } else {
                if ($conn->errno === 1062) {
                    $err = 'Category name must be unique.';
                } else {
                    $err = 'Error: ' . $conn->error;
                }
            }
            $stmt->close();
        } else {
            $err = 'Error: ' . $conn->error;
        }
    }
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $conn->query("DELETE FROM category WHERE category_id = $delete_id");
}

// Fetch categories
$categories = $conn->query("SELECT * FROM category ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --light-color: #f5f6fa;
            --dark-color: #2c3e50;
            --text-color: #2c3e50;
            --sidebar-width: 250px;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background-color: var(--primary-color);
            position: fixed;
            left: 0;
            top: 0;
            padding: 20px 0;
            color: white;
        }
        .logo {
            padding: 0 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: bold;
        }
        .logo i {
            margin-right: 10px;
            color: var(--accent-color);
        }
        .nav-menu {
            list-style: none;
        }
        .nav-menu li {
            margin-bottom: 5px;
            position: relative;
        }
        .nav-menu li a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            transition: background-color 0.3s;
        }
        .nav-menu li a.active, .nav-menu li a:hover {
            background-color: var(--secondary-color);
        }
        .nav-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 40px 20px 20px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 30px 40px;
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
        }
        form {
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 15px;
        }
        textarea {
            resize: vertical;
            min-height: 60px;
        }
        .btn {
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 15px;
            transition: background-color 0.2s;
        }
        .btn:hover {
            background-color: #217dbb;
        }
        .message {
            margin-bottom: 18px;
            padding: 10px;
            border-radius: 4px;
            font-size: 15px;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }
        th, td {
            padding: 12px 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        th {
            background-color: #2c3e50;
            color: #fff;
            font-weight: 500;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
            }
            .logo span {
                display: none;
            }
            .nav-menu li a span {
                display: none;
            }
            .main-content {
                margin-left: 60px;
                width: calc(100% - 60px);
            }
            .container {
                padding: 10px;
            }
            th, td {
                padding: 8px 4px;
                font-size: 13px;
            }
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            left: 100%;
            top: 0;
            background-color: var(--primary-color);
            min-width: 180px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 4px;
            z-index: 100;
            padding: 0;
        }
        .dropdown:hover > .dropdown-menu, .dropdown:focus-within > .dropdown-menu {
            display: block;
        }
        .dropdown-menu li {
            margin-bottom: 0;
        }
        .dropdown-menu li a {
            padding: 12px 20px;
            color: white;
            background: none;
            border-radius: 0;
        }
        .dropdown-menu li a:hover {
            background-color: var(--secondary-color);
        }
        .dropdown-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-search-location"></i>
            <span>FindIt</span>
        </div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle"><i class="fas fa-eye"></i> <span>View Menu</span> <i class="fas fa-caret-down" style="margin-left:auto;"></i></a>
                <ul class="dropdown-menu">
                    <li><a href="view_lost.php"><i class="fas fa-search"></i> <span>View Lost</span></a></li>
                    <li><a href="view_found.php"><i class="fas fa-search"></i> <span>View Found</span></a></li>
                    <li><a href="my_claims.php"><i class="fas fa-clipboard-check"></i> <span>View Claim</span></a></li>
                </ul>
            </li>
            <li><a href="user_credential.php"><i class="fas fa-list"></i> <span>User Credentials</span></a></li>
            <li><a href="category.php" class="active"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="container">
            <h2>Category Management</h2>
            <?php if ($err): ?>
                <div class="message error"><?php echo htmlspecialchars($err); ?></div>
            <?php elseif ($success): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <div class="form-group">
                    <label for="category_name">Category Name <span style="color:red;">*</span></label>
                    <input type="text" id="category_name" name="category_name" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="btn"><i class="fas fa-plus"></i> Add Category</button>
            </form>
            <h3 style="margin-top:40px;">All Categories</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($categories && $categories->num_rows > 0): ?>
                        <?php while($row = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['category_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                <td>
                                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this category?');" style="display:inline;">
                                        <input type="hidden" name="delete_id" value="<?php echo $row['category_id']; ?>">
                                        <button type="submit" class="btn" style="background-color:#e74c3c;"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">No categories found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php if ($categories) $categories->free(); $conn->close(); ?> 