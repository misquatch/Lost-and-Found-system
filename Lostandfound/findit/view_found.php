<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "findit";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $conn->query("DELETE FROM found_item WHERE found_item_id = $delete_id");
}

// Fetch categories for filter dropdown
$categories_result = $conn->query("SELECT category_id, category_name FROM category ORDER BY category_name ASC");
$categories = [];
if ($categories_result) {
    while ($cat_row = $categories_result->fetch_assoc()) {
        $categories[] = $cat_row;
    }
}

// Initialize filter variables
$category_filter = isset($_GET['category_filter']) ? intval($_GET['category_filter']) : 0;

// Prepare SQL query with possible filters
$sql = "SELECT f.*, c.category_name 
        FROM found_item f 
        LEFT JOIN category c ON f.category_id = c.category_id";

// Apply filters if set
$where_clauses = [];

if ($category_filter > 0) {
    $where_clauses[] = "f.category_id = $category_filter";
}

// Add WHERE clause if any filters applied
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY f.created_at DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindIt - View Found Items</title>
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
        
        /* Sidebar Styles */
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
        
        .nav-menu li a:hover, .nav-menu li a.active {
            background-color: var(--secondary-color);
        }
        
        .nav-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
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
        
        .dropdown-menu li a:hover, .dropdown-menu li a.active {
            background-color: var(--secondary-color);
        }
        
        .dropdown-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 20px;
        }

        .dashboard-header {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dashboard-header h1 {
            font-size: 24px;
            color: var(--text-color);
        }

        .filter-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
            padding: 10px;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            margin: 0 0 15px 0;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            margin: 0;
            padding: 0;
        }
        
        .filter-group label {
            font-size: 14px;
            font-weight: 600;
            color: white;
            margin-right: 8px;
            white-space: nowrap;
        }
        
        .filter-group select {
            padding: 6px 10px;
            border: none;
            border-radius: 3px;
            min-width: 180px;
            background-color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        
        .filter-group select:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.5);
        }
        
        .filter-actions {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-left: auto;
        }
        
        .filter-btn {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 6px 12px;
            border-radius: 3px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .reset-btn {
            background-color: rgba(0, 0, 0, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 6px 12px;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }
        
        .reset-btn:hover {
            background-color: rgba(0, 0, 0, 0.3);
            transform: translateY(-1px);
        }

        .items-table {
            width: 100%;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .items-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th,
        .items-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .items-table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
        }

        .items-table tr:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-claimed {
            background-color: #d4edda;
            color: #155724;
        }

        .status-unclaimed {
            background-color: #ffeeba;
            color: #856404;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-view {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-edit {
            background-color: #ffc107;
            color: #000;
        }
        
        .delete-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .delete-btn:hover {
            background-color: #c0392b;
        }
        
        .edit-btn {
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .edit-btn:hover {
            background-color: #217dbb;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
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

            .search-bar input {
                width: 200px;
            }

            .items-table {
                display: block;
                overflow-x: auto;
            }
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
                    <li><a href="view_found.php" class="active"><i class="fas fa-search"></i> <span>View Found</span></a></li>
                    <li><a href="my_claims.php"><i class="fas fa-clipboard-check"></i> <span>View Claim</span></a></li>
                </ul>
            </li>
            <li><a href="user_credential.php"><i class="fas fa-list"></i> <span>User Credentials</span></a></li>
            <li><a href="category.php"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Found Items</h1>
            <form method="GET" action="view_found.php" class="filter-bar">
                <div class="filter-group">
                    <label for="category_filter">Category:</label>
                    <select name="category_filter" id="category_filter">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['category_id']; ?>" <?php echo ($category_filter == $category['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="filter-btn">Apply Filter</button>
                    <a href="view_found.php" class="reset-btn">Reset</a>
                </div>
            </form>
        </div>

        <div class="items-table">
            <table>
                <thead>
                    <tr>
                        <th>Found Item ID</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Date Found</th>
                        <th>Time Found</th>
                        <th>Location Found</th>
                        <th>Current Location</th>
                        <th>Contact Preference</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['found_item_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo htmlspecialchars($row['date_found']); ?></td>
                                <td><?php echo htmlspecialchars($row['time_found']); ?></td>
                                <td><?php echo htmlspecialchars($row['location_found']); ?></td>
                                <td><?php echo htmlspecialchars($row['current_location']); ?></td>
                                <td><?php echo htmlspecialchars($row['contact_preference']); ?></td>
                                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this item?');" style="display:inline;">
                                            <input type="hidden" name="delete_id" value="<?php echo $row['found_item_id']; ?>">
                                            <button type="submit" class="delete-btn"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                        <a href="edit_found.php?id=<?php echo $row['found_item_id']; ?>" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" style="text-align:center;">No found items found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php if ($result) $result->free(); $conn->close(); ?>
