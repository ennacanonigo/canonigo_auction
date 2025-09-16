<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seller') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$seller_id = $_SESSION['user_id'];

// Fetch seller's earnings from completed payments
$stmt = $pdo->prepare("
    SELECT p.id, p.item_id, p.amount, p.payment_status, p.payment_time, i.name AS item_name, i.end_time
    FROM payments p
    JOIN items i ON p.item_id = i.id
    WHERE i.seller_id = ? AND p.payment_status = 'Completed'
    ORDER BY p.payment_time DESC
");
$stmt->execute([$seller_id]);
$earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total earnings
$total_earnings = 0;
foreach ($earnings as $payment) {
    $total_earnings += $payment['amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - Canonigo Auction Platform</title>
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

        .card {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .welcome-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .welcome-card h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .welcome-card p {
            color: #34495e;
            margin-bottom: 8px;
        }

        .card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .card p {
            color: #34495e;
            margin-bottom: 15px;
        }

        .auction-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .auction-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .auction-card:hover {
            transform: translateY(-5px);
        }

        .auction-card h4 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .auction-card p {
            color: #34495e;
            margin-bottom: 8px;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }

        .btn-action {
            background: #3498db;
            color: #ffffff;
        }

        .btn-action:hover {
            background: #2980b9;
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

            .auction-card {
                padding: 10px;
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
                    <li><a href="list_item.php">List New Item</a></li>
                    <li><a href="seller_bids.php">Bidding History</a></li>
                    <li><a href="seller_earnings.php" class="active">Earnings</a></li>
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
                    <div class="welcome-card">
                        <h2>Earnings, <?php echo htmlspecialchars($username); ?>!</h2>
                        <p>Your role: Seller</p>
                    </div>

                    <!-- Earnings -->
                    <h3>Your Earnings</h3>
                    <p>Total Earnings: $<?php echo number_format($total_earnings, 2); ?></p>
                    <?php if (empty($earnings)): ?>
                        <p>No earnings recorded yet.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($earnings as $payment): ?>
                                <div class="auction-card">
                                    <h4><?php echo htmlspecialchars($payment['item_name']); ?></h4>
                                    <p>Payment Amount: $<?php echo number_format($payment['amount'], 2); ?></p>
                                    <p>Payment Status: <?php echo htmlspecialchars($payment['payment_status']); ?></p>
                                    <p>Payment Time: <?php echo htmlspecialchars($payment['payment_time']); ?></p>
                                    <p>Auction Ended: <?php echo htmlspecialchars($payment['end_time']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p><a href="dashboard_seller.php" class="btn btn-action">Back to Dashboard</a></p>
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