<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seller') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$seller_id = $_SESSION['user_id'];

// Fetch Seller's listed items (for bid filtering)
$stmt = $pdo->prepare("SELECT id, name, starting_bid, end_time, status FROM items WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch bidding history for seller's items
$stmt = $pdo->prepare("
    SELECT b.id, b.item_id, b.bid_amount, b.bid_time, i.name AS item_name, i.status, u.username AS bidder_name
    FROM bids b
    JOIN items i ON b.item_id = i.id
    JOIN users u ON b.bidder_id = u.id
    WHERE i.seller_id = ?
    ORDER BY b.item_id, b.bid_time DESC
");
$stmt->execute([$seller_id]);
$bidding_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group bids by item_id for easier display
$bids_by_item = [];
foreach ($bidding_history as $bid) {
    $bids_by_item[$bid['item_id']][] = $bid;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bidding History - Canonigo Auction Platform</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bid-details {
            margin-top: 10px;
        }

        .bid-card {
            background: #ffffff;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .bid-card p {
            color: #34495e;
            margin-bottom: 5px;
        }

        .toggle-bids {
            background: #3498db;
            color: #ffffff;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }

        .toggle-bids:hover {
            background: #2980b9;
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

            .bid-card {
                padding: 8px;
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
                    <li><a href="seller_bids.php" class="active">Bidding History</a></li>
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
                <div class="card">
                    <div class="welcome-card">
                        <h2>Bidding History, <?php echo htmlspecialchars($username); ?>!</h2>
                        <p>Your role: Seller</p>
                    </div>

                    <!-- Bidding History -->
                    <h3>Bidding History</h3>
                    <?php if (empty($bidding_history)): ?>
                        <p>No bids have been placed on your items yet.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($items as $item): ?>
                                <?php if (isset($bids_by_item[$item['id']])): ?>
                                    <div class="auction-card">
                                        <h4><?php echo htmlspecialchars($item['name']); ?> <button class="toggle-bids" data-item-id="<?php echo $item['id']; ?>">Show Bids</button></h4>
                                        <div class="bid-details" id="bids-<?php echo $item['id']; ?>" style="display: none;">
                                            <?php foreach ($bids_by_item[$item['id']] as $bid): ?>
                                                <div class="bid-card">
                                                    <p>Bidder: <?php echo htmlspecialchars($bid['bidder_name']); ?></p>
                                                    <p>Bid Amount: $<?php echo number_format($bid['bid_amount'], 2); ?></p>
                                                    <p>Bid Time: <?php echo htmlspecialchars($bid['bid_time']); ?></p>
                                                    <p>Auction Status: <?php echo htmlspecialchars($bid['status']); ?></p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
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

        // Toggle bid details visibility
        document.querySelectorAll('.toggle-bids').forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.getAttribute('data-item-id');
                const bidDetails = document.getElementById(`bids-${itemId}`);
                if (bidDetails.style.display === 'none') {
                    bidDetails.style.display = 'block';
                    this.textContent = 'Hide Bids';
                } else {
                    bidDetails.style.display = 'none';
                    this.textContent = 'Show Bids';
                }
            });
        });
    </script>
</body>
</html>