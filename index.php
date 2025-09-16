<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canonigo Auction Platform</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(45deg,rgb(216, 30, 30),rgb(235, 96, 16), #ffff00);
            background-size: 200% 200%;
            animation: fireAnimation 10s ease infinite;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        @keyframes fireAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            background-color:rgb(173, 72, 13);
            padding: 1rem;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
        }
        .navbar a:hover {
            background-color:rgb(157, 76, 10);
        }
        .container {
            text-align: center;
            background: rgba(255, 255, 255, 0.6);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h2 {
            color:rgb(173, 64, 13);
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        p {
            color: #4a4a4a;
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
        }
        .btn-action {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color:rgba(255, 115, 105, 0.81);
            color: white;
            text-decoration: none;
            border-radius: 20px;
            font-size: 1rem;
        }
        .btn-action:hover {
            background-color:rgb(255, 20, 165);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <a href="index.php">Home</a>
        <a href="auctions.php">Auctions</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['role'] === 'Seller'): ?>
                <a href="DashboardSeller/dashboard_seller.php">Dashboard</a>
            <?php elseif ($_SESSION['role'] === 'Admin'): ?>
                <a href="DashboardAdmin/dashboard_admin.php">Dashboard</a>
            <?php elseif ($_SESSION['role'] === 'Bidder'): ?>
                <a href="DashboardBidder/dashboard_bidder.php">Dashboard</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
    <div class="container">
        <div class="card">
            <h2>Welcome to Online Auction Platform</h2>
            <p>Online Auction Platform is your trusted place where buyers and sellers meet in real time. Enjoy secure bidding, real-time competition, integrated payments, and fraud detection tools. Whether you're selling rare collectibles or bidding on unique finds, this is your auction!</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <p><a href="register.php" class="btn-action">Get Started</a></p>
            <?php else: ?>
                <?php if ($_SESSION['role'] === 'Seller'): ?>
                    <p><a href="DashboardSeller/dashboard_seller.php" class="btn-action">Go to Dashboard</a></p>
                <?php elseif ($_SESSION['role'] === 'Admin'): ?>
                    <p><a href="DashboardAdmin/dashboard_admin.php" class="btn-action">Go to Dashboard</a></p>
                <?php elseif ($_SESSION['role'] === 'Bidder'): ?>
                    <p><a href="DashboardBidder/dashboard_bidder.php" class="btn-action">Go to Dashboard</a></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>