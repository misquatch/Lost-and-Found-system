<?php
session_start();

$host = "localhost";
$user = "root";
$password = "";
$db = "findit";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $email = $conn->real_escape_string($email);
        $sql = "SELECT * FROM admin WHERE email = '$email'";
        $result = $conn->query($sql);

        if ($result && $result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                // Set necessary session variables
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['user_id'] = $admin['admin_id']; // Also set user_id for dashboard compatibility
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_logged_in'] = true; // Flag specifically for authentication checks
                
                header("Location: admin_dashboard.php"); // Redirect to dashboard
                exit;
            } else {
                $error = 'Incorrect password.';
            }
        } else {
            $error = 'No admin found with that email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg,rgb(164, 231, 243) 0%,rgb(215, 191, 240) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c3e50;
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            padding: 40px;
            transform: translateY(0);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.25);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #4a69bd;
            font-size: 28px;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }
        h2:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, #4a69bd, #764ba2);
            border-radius: 3px;
        }
        form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #4a4a4a;
        }
        form input {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.3s;
            box-sizing: border-box;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05) inset;
        }
        form input:focus {
            border-color: #764ba2;
            box-shadow: 0 0 0 3px rgba(118, 75, 162, 0.2);
            outline: none;
        }
        form button {
            background: linear-gradient(to right, #4a69bd, #764ba2);
            color: #fff;
            border: none;
            padding: 14px 24px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(74, 105, 189, 0.3);
            position: relative;
            overflow: hidden;
        }
        form button:hover {
            box-shadow: 0 6px 15px rgba(74, 105, 189, 0.4);
            transform: translateY(-2px);
        }
        form button:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(74, 105, 189, 0.3);
        }
        .error {
            text-align: center;
            margin-bottom: 25px;
            color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
            padding: 10px;
            border-radius: 6px;
            font-weight: 500;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #4a69bd;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: #764ba2;
        }
        .input-group {
            position: relative;
            margin-bottom: 20px;
        }
        .input-group i {
            position: absolute;
            left: 15px;
            top: 42px;
            color: #aaa;
            transition: color 0.3s;
        }
        .input-group input {
            padding-left: 40px;
        }
        .input-group input:focus + i {
            color: #764ba2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>FindIT Admin Login</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter your email" required>
                <i class="fas fa-envelope"></i>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
                <i class="fas fa-lock"></i>
            </div>
            <button type="submit"><i class="fas fa-sign-in-alt"></i> Login</button>
        </form>
        <a href="../findituser/home.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Homepage</a>
    </div>
</body>
</html>
<?php $conn->close(); ?>
