<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

$stmt = $pdo->query("SELECT COUNT(*) AS total_users FROM users");
$total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];

$stmt = $pdo->query("SELECT COUNT(*) AS active_auctions FROM items WHERE status = 'Active'");
$active_auctions = $stmt->fetch(PDO::FETCH_ASSOC)['active_auctions'];

$stmt = $pdo->query("
    SELECT COUNT(*) AS flagged_bids 
    FROM bids b
    JOIN items i ON b.item_id = i.id
    WHERE b.bid_amount > i.current_bid * 2
");
$flagged_bids = $stmt->fetch(PDO::FETCH_ASSOC)['flagged_bids'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Canonigo Auction Platform</title>
    <style>
        body {
            background: linear-gradient(135deg, #74ebd5, #ACB6E5);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            color: #ffffff;
        }

        .wrapper {
            display: flex;
        }

        .sidebar {
            width: 240px;
            background: rgba(33, 50, 69, 0.9);
            color: white;
            min-height: 100vh;
            padding: 20px;
            backdrop-filter: blur(10px);
        }

        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 30px;
            color: #7FFFD4;
        }

        .sidebar-nav ul {
            list-style: none;
            padding: 0;
        }

        .sidebar-nav ul li {
            margin-bottom: 15px;
        }

        .sidebar-nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            padding: 8px 12px;
            display: block;
            border-radius: 6px;
            transition: background 0.3s, color 0.3s;
        }

        .sidebar-nav ul li a.active,
        .sidebar-nav ul li a:hover {
            background-color: #5eead4;
            color: #062726;
        }

        .main-content {
            flex: 1;
            padding: 40px;
            background: transparent;
        }

        .navbar {
            margin-bottom: 20px;
        }

        .toggle-sidebar {
            text-decoration: none;
            font-weight: bold;
            font-size: 18px;
            color: #ffffff;
        }

        .card {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        }

        .auction-grid {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .auction-card {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 20px;
            border-radius: 12px;
            flex: 1 1 30%;
            text-align: center;
            backdrop-filter: blur(8px);
            transition: transform 0.2s;
            min-height: 150px; /* Ensure enough height for content */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .auction-card:hover {
            transform: scale(1.03);
        }

        .auction-card h4 {
            margin-top: 0;
            color: #b2f5ea;
        }

        .btn.btn-action {
            display: inline-block;
            background: #38b2ac;
            color: white;
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
            font-weight: bold;
            transition: background 0.3s;
            width: auto; /* Ensure button fits content */
        }

        .btn.btn-action:hover {
            background: #2c7a7b;
        }

        .btn-logout {
            display: inline-block;
            background: #e53e3e;
            padding: 8px 12px;
            color: white;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 20px;
            text-align: center;
        }

        .btn-logout:hover {
            background: #c53030;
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
                    <li><a href="dashboard_admin.php" class="active">Dashboard</a></li>
                    <li><a href="manage_users.php">Manage Users</a></li>
                    <li><a href="manage_auctions.php">Manage Auctions</a></li>
                    <li><a href="fraud_detection.php">Fraud Detection</a></li>
                    <li><a href="../logout.php" class="btn-logout">Logout</a></li>
                </ul>
            </nav>
        </aside>
        <main class="main-content">
            <div class="navbar">
                <a href="#" class="toggle-sidebar">☰ Menu</a>
            </div>
            <div class="container">
                <div class="card">
                    <h2>Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
                    <p>Your role: Admin</p>
                    <h3>Admin Dashboard</h3>
                    <div class="auction-grid">
                        <div class="auction-card">
                            <h4>Total Users</h4>
                            <p><?php echo $total_users; ?></p>
                            <a href="manage_users.php" class="btn btn-action">Manage Users</a>
                        </div>
                        <div class="auction-card">
                            <h4>Active Auctions</h4>
                            <p><?php echo $active_auctions; ?></p>
                            <a href="manage_auctions.php" class="btn btn-action">Manage Auctions</a>
                        </div>
                        <div class="auction-card">
                            <h4>Flagged Activities</h4>
                            <p><?php echo $flagged_bids; ?> suspicious bids</p>
                            <a href="fraud_detection.php" class="btn btn-action">View Fraud Detection</a>
                        </div>
                    </div>
                    <p><a href="manage_auctions.php" class="btn btn-action">View All Auctions</a></p>
                </div>
            </div>
        </main>
    </div>
    <script>
        document.querySelector('.toggle-sidebar').addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>