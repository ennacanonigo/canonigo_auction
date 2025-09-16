<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seller') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$seller_id = $_SESSION['user_id'];

// Fetch Seller's listed items
$stmt = $pdo->prepare("SELECT id, name, starting_bid, end_time, status FROM items WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle item deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    try {
        $stmt = $pdo->prepare("SELECT status FROM items WHERE id = ? AND seller_id = ?");
        $stmt->execute([$item_id, $seller_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($item && $item['status'] === 'Active') {
            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ? AND seller_id = ?");
            $stmt->execute([$item_id, $seller_id]);
            $success = "Item deleted successfully!";
            // Refresh items
            $stmt = $pdo->prepare("SELECT id, name, starting_bid, end_time, status FROM items WHERE seller_id = ?");
            $stmt->execute([$seller_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Cannot delete item with bids or invalid item.";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - Canonigo Auction Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1e3c72, #2ea043);
            min-height: 100vh;
            color: #333;
        }

        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background:rgb(104, 181, 245);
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
            background: #2ea043;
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

        .card h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .card p {
            color: #34495e;
            margin-bottom: 15px;
        }

        .error {
            color: #e74c3c;
            background: #ffe6e6;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .success {
            color: #27ae60;
            background: #e8f4f8;
            padding: 10px;
            border-radius: 5px;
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

        .btn-delete {
            background: #e74c3c;
            color: #ffffff;
        }

        .btn-delete:hover {
            background: #c0392b;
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
                    <li><a href="dashboard_seller.php" class="active">Dashboard</a></li>
                    <li><a href="list_item.php">List New Item</a></li>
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
                <div class="card">
                    <div class="welcome-card">
                        <h2>Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
                        <p>Your role: Seller</p>
                    </div>
                    <?php if (isset($error)): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>
                    <?php if (isset($success)): ?>
                        <p class="success"><?php echo htmlspecialchars($success); ?></p>
                    <?php endif; ?>

                    <!-- Listed Items -->
                    <h3>Your Listed Items</h3>
                    <?php if (empty($items)): ?>
                        <p>No items listed yet.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($items as $item): ?>
                                <div class="auction-card">
                                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p>Starting Bid: $<?php echo number_format($item['starting_bid'], 2); ?></p>
                                    <p>Ends: <?php echo htmlspecialchars($item['end_time']); ?></p>
                                    <p>Status: <?php echo htmlspecialchars($item['status']); ?></p>
                                    <p>
                                        <a href="edit_item.php?id=<?php echo $item['id']; ?>" class="btn btn-action">Edit</a>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="delete_item" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this item?');">Delete</button>
                                        </form>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p><a href="list_item.php" class="btn btn-action">List New Item</a></p>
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