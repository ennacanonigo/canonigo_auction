<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);

    try {
        if ($action === 'end') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'Ended', end_time = NOW() WHERE id = ?");
            $stmt->execute([$item_id]);
            $_SESSION['success'] = "Auction ended successfully.";
        } elseif ($action === 'cancel') {
            $stmt = $pdo->prepare("UPDATE items SET status = 'Cancelled' WHERE id = ?");
            $stmt->execute([$item_id]);
            $_SESSION['success'] = "Auction cancelled successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Action failed: " . $e->getMessage();
    }
    header("Location: manage_auctions.php");
    exit;
}

$stmt = $pdo->query("
    SELECT i.id, i.name, i.status, i.starting_bid, i.current_bid, i.end_time, u.username AS seller 
    FROM items i 
    JOIN users u ON i.seller_id = u.id 
    ORDER BY i.end_time DESC
");
$auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Auctions - Canonigo Auction Platform</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            background: linear-gradient(120deg, #0b001f, #1a0033, #000033);
            background-size: 400% 400%;
            animation: stars 30s ease infinite;
            color: #eee;
        }

        @keyframes stars {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            background-color: rgba(58, 12, 163, 0.9);
            color: #fff;
            width: 250px;
            padding: 20px;
        }

        .sidebar-header h2 {
            margin: 0;
        }

        .sidebar-nav ul {
            list-style: none;
            padding: 0;
        }

        .sidebar-nav ul li {
            margin: 15px 0;
        }

        .sidebar-nav a {
            color: #f2f2f2;
            text-decoration: none;
            font-weight: bold;
        }

        .sidebar-nav a.active {
            background-color: #8e44ad;
            padding: 8px;
            border-radius: 5px;
            display: inline-block;
        }

        .btn-logout {
            background-color: #c0392b;
            padding: 8px;
            border-radius: 5px;
            display: inline-block;
            color: white;
        }

        .main-content {
            flex-grow: 1;
            background-color: rgba(0, 0, 51, 0.8);
            padding: 20px;
        }

        .navbar {
            background-color: #6c5ce7;
            padding: 10px;
        }

        .container {
            margin-top: 20px;
        }

        .card {
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
            backdrop-filter: blur(8px);
        }

        .auction-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 20px;
        }

        .auction-card {
            background-color: rgba(255, 255, 255, 0.15);
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.4);
            backdrop-filter: blur(6px);
        }

        .auction-card h4 {
            margin-top: 0;
            color: #ffddff;
        }

        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background-color: #7f8ff4;
            color: #fff;
            font-weight: bold;
        }

        .btn:hover {
            background-color: #5c6bc0;
        }

        .btn-action {
            margin: 5px 3px;
        }

        .error {
            color: #fff0f0;
            background-color: #e74c3c;
            padding: 8px;
            border-radius: 5px;
        }

        .success {
            color: #e0ffe0;
            background-color: #2ecc71;
            padding: 8px;
            border-radius: 5px;
        }

        .toggle-sidebar {
            text-decoration: none;
            color: #fff;
            font-weight: bold;
        }

        @media screen and (max-width: 768px) {
            .sidebar {
                display: none;
                position: absolute;
                z-index: 10;
                height: 100vh;
                left: 0;
                top: 0;
            }

            .sidebar.active {
                display: block;
                background-color: #2c3e50;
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
                    <li><a href="dashboard_admin.php">Dashboard</a></li>
                    <li><a href="manage_users.php">Manage Users</a></li>
                    <li><a href="manage_auctions.php" class="active">Manage Auctions</a></li>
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
                    <h2>Manage Auctions, <?php echo htmlspecialchars($username); ?>!</h2>

                    <?php if (isset($_SESSION['error'])): ?>
                        <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <h3>Auction Management</h3>

                    <?php if (empty($auctions)): ?>
                        <p>No auctions found.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($auctions as $auction): ?>
                                <div class="auction-card">
                                    <h4><?php echo htmlspecialchars($auction['name']); ?></h4>
                                    <p>Seller: <?php echo htmlspecialchars($auction['seller']); ?></p>
                                    <p>Starting Bid: $<?php echo number_format($auction['starting_bid'], 2); ?></p>
                                    <p>Current Bid: $<?php echo number_format($auction['current_bid'] ?: $auction['starting_bid'], 2); ?></p>
                                    <p>Status: <?php echo htmlspecialchars($auction['status']); ?></p>
                                    <p>Ends: <?php echo htmlspecialchars($auction['end_time']); ?></p>

                                    <?php if ($auction['status'] === 'Active'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="item_id" value="<?php echo $auction['id']; ?>">
                                            <button type="submit" name="action" value="end" class="btn btn-action">End</button>
                                            <button type="submit" name="action" value="cancel" class="btn btn-action">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p><a href="dashboard_admin.php" class="btn btn-action">← Back to Dashboard</a></p>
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
