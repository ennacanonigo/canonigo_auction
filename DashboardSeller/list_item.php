<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seller') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $starting_bid = filter_input(INPUT_POST, 'starting_bid', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $end_time = $_POST['end_time'];
    $seller_id = $_SESSION['user_id'];

    if (empty($name) || empty($description) || empty($starting_bid) || empty($end_time)) {
        $error = "Please fill in all fields.";
    } elseif ($starting_bid <= 0) {
        $error = "Starting bid must be greater than 0.";
    } elseif (strtotime($end_time) <= time()) {
        $error = "End time must be in the future.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO items (seller_id, name, description, starting_bid, end_time) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$seller_id, $name, $description, $starting_bid, $end_time]);
            $success = "Item listed successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Item - Canonigo Auction Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #4facfe, #00f2c3);
            min-height: 100vh;
            color: #333;
        }

        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #ffffff;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .sidebar.active {
            width: 60px;
        }

        .sidebar-header h2 {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .sidebar-nav ul {
            list-style: none;
        }

        .sidebar-nav ul li {
            margin-bottom: 15px;
        }

        .sidebar-nav ul li a {
            color: #2c3e50;
            text-decoration: none;
            font-size: 16px;
            display: block;
            padding: 10px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar-nav ul li a:hover,
        .sidebar-nav ul li a.active {
            background: #00f2c3;
            color: #ffffff;
        }

        .btn-logout {
            background: #e74c3c;
            color: #ffffff !important;
            text-align: center;
        }

        .main-content {
            flex: 1;
            padding: 20px;
        }

        .navbar {
            background: #ffffff;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        .toggle-sidebar {
            color: #2c3e50;
            text-decoration: none;
            font-size: 18px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .form-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
        }

        .form-card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
        }

        .error {
            color: #e74c3c;
            background: #ffe6e6;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }

        .success {
            color: #27ae60;
            background: #e8f4f8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            color: #2c3e50;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            color: #34495e;
        }

        .form-group textarea {
            resize: vertical;
        }

        button[type="submit"] {
            background: #3498db;
            color: #ffffff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            transition: background 0.3s;
        }

        button[type="submit"]:hover {
            background: #2980b9;
        }

        .form-footer {
            text-align: center;
            margin-top: 15px;
        }

        .form-footer a {
            color: #3498db;
            text-decoration: none;
            font-size: 16px;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                height: 100%;
                z-index: 1000;
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
                width: 250px;
            }

            .main-content {
                margin-left: 0;
            }

            .form-card {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Canonigo Auction</h2>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="../auctions.php">Auctions</a></li>
                    <li><a href="dashboard_seller.php">Dashboard</a></li>
                    <li><a href="list_item.php" class="active">List New Item</a></li>
                    <li><a href="seller_bids.php">Bidding History</a></li>
                    <li><a href="seller_earnings.php">Earnings</a></li>
                    <li><a href="../logout.php" class="btn-logout">Logout</a></li>
                </ul>
            </nav>
        </aside>
        <main class="main-content">
            <div class="navbar">
                <a href="#" class="toggle-sidebar">☰ Menu</a>
            </div>
            <div class="container">
                <div class="form-card">
                    <h2>List New Auction Item</h2>
                    <?php if (isset($error)): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>
                    <?php if (isset($success)): ?>
                        <p class="success"><?php echo htmlspecialchars($success); ?></p>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name">Item Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="starting_bid">Starting Bid ($)</label>
                            <input type="number" id="starting_bid" name="starting_bid" step="0.01" min="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="end_time">Auction End Time</label>
                            <input type="datetime-local" id="end_time" name="end_time" required>
                        </div>
                        <button type="submit">List Item</button>
                        <p class="form-footer"><a href="dashboard_seller.php">Back to Dashboard</a></p>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script>
        document.querySelector('.toggle-sidebar').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>