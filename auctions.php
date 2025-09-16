<?php
session_start();
require_once 'config/db_connect.php';

// Fetch active items (end_time > now)
$stmt = $pdo->prepare("SELECT items.id, items.name, items.description, items.starting_bid, items.end_time, users.username 
                       FROM items 
                       JOIN users ON items.seller_id = users.id 
                       WHERE items.end_time > NOW()");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auctions - Canonigo Auction Platform</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(45deg, #ff0000, #ffa500, #ffff00);
            background-size: 200% 200%;
            animation: fireAnimation 10s ease infinite;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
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
            background-color:rgb(235, 119, 11);
            padding: 1rem;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            z-index: 1000;
        }
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
        }
        .navbar a:hover {
            background-color:rgba(238, 65, 12, 0.93);
        }
        .container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 80px; /* Space for navbar */
            padding-bottom: 20px;
        }
        .card {
            background: rgba(255, 255, 255, 0.6);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 80%;
            max-width: 1200px;
        }
        h2 {
            color:rgb(233, 115, 18);
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .auction-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        .auction-card {
            background: rgba(255, 255, 255, 0.8);
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .auction-card h3 {
            color: #6a0dad;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        .auction-card p {
            color: #4a4a4a;
            font-size: 1rem;
            margin: 0.25rem 0;
        }
        .btn-action {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: #ff69b4;
            color: white;
            text-decoration: none;
            border-radius: 20px;
            font-size: 1rem;
        }
        .btn-action:hover {
            background-color: #ff1493;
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
            <h2>Active Auctions</h2>
            <?php if (empty($items)): ?>
                <p>No active auctions available.</p>
            <?php else: ?>
                <div class="auction-grid">
                    <?php foreach ($items as $item): ?>
                        <div class="auction-card">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p><?php echo htmlspecialchars($item['description']); ?></p>
                            <p>Starting Bid: $<?php echo number_format($item['starting_bid'], 2); ?></p>
                            <p>Ends: <?php echo htmlspecialchars($item['end_time']); ?></p>
                            <p>Seller: <?php echo htmlspecialchars($item['username']); ?></p>
                            <p class="placeholder">[Place Bid - Coming Soon]</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Seller'): ?>
                <p><a href="DashboardSeller/list_item.php" class="btn btn-action">List New Item</a></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>