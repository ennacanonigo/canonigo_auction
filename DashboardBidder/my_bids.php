<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Bidder') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$bidder_id = $_SESSION['user_id'];

// Fetch bidder's bidding history with payment status
$stmt = $pdo->prepare("
    SELECT 
        b.id, 
        b.item_id, 
        b.bid_amount, 
        b.bid_time, 
        i.name, 
        i.current_bid, 
        i.current_bidder_id,
        i.starting_bid,
        i.end_time, 
        i.status,
        CASE 
            WHEN (b.bidder_id = i.current_bidder_id AND (i.status = 'Active' OR i.status = 'Ended' OR i.status = 'Paid'))
                OR (p.payment_status = 'Completed' AND b.bid_amount = i.current_bid) THEN 'Winning' 
            ELSE 'Outbid' 
        END AS bid_status,
        p.payment_status,
        CASE 
            WHEN i.end_time < NOW() THEN 'Ended' 
            ELSE i.status 
        END AS effective_status
    FROM bids b
    JOIN items i ON b.item_id = i.id
    LEFT JOIN payments p ON p.item_id = i.id AND p.bidder_id = b.bidder_id
    WHERE b.bidder_id = ?
    ORDER BY b.bid_time DESC
");
$stmt->execute([$bidder_id]);
$bidding_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bids - Canonigo Auction Platform</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Canonigo Auction</h2>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard_bidder.php">Dashboard</a></li>
                    <li><a href="my_bids.php" class="active">My Bids</a></li>
                    <li><a href="dashboard_bidder.php#payment-history">Payments</a></li>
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
                    <h2>My Bids, <?php echo htmlspecialchars($username); ?>!</h2>
                    <p>Your role: Bidder</p>
                    <?php if (isset($_SESSION['error'])): ?>
                        <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['success'])): ?>
                        <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <!-- Bidding History -->
                    <h3>My Bids</h3>
                    <?php if (empty($bidding_history)): ?>
                        <p>You have not placed any bids yet.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($bidding_history as $bid): ?>
                                <div class="auction-card" data-item-id="<?php echo $bid['item_id']; ?>">
                                    <h4><?php echo htmlspecialchars($bid['name']); ?></h4>
                                    <p>Your Bid: $<?php echo number_format($bid['bid_amount'], 2); ?></p>
                                    <p>Current Bid: $<?php echo number_format($bid['current_bid'] ?: $bid['starting_bid'], 2); ?></p>
                                    <p>Bid Time: <?php echo htmlspecialchars($bid['bid_time']); ?></p>
                                    <p>Status: <span class="bid-status-<?php echo strtolower($bid['bid_status']); ?>"><?php echo htmlspecialchars($bid['bid_status']); ?></span></p>
                                    <p>Auction Ends: <?php echo htmlspecialchars($bid['end_time']); ?></p>
                                    <p>Effective Status: <?php echo htmlspecialchars($bid['effective_status']); ?></p>
                                    <?php if ($bid['bid_status'] === 'Winning' && $bid['effective_status'] === 'Ended' && (is_null($bid['payment_status']) || $bid['payment_status'] !== 'Completed')): ?>
                                        <form method="POST" action="process_payment.php">
                                            <input type="hidden" name="item_id" value="<?php echo $bid['item_id']; ?>">
                                            <input type="hidden" name="amount" value="<?php echo $bid['bid_amount']; ?>">
                                            <button type="submit" name="process_payment" class="btn btn-action">Pay Now</button>
                                        </form>
                                    <?php elseif ($bid['payment_status'] === 'Completed'): ?>
                                        <p>Payment: Completed</p>
                                    <?php elseif ($bid['payment_status'] === 'Pending'): ?>
                                        <p>Payment: Pending</p>
                                    <?php else: ?>
                                        <p>
                                            <?php
                                            if ($bid['bid_status'] !== 'Winning') {
                                                echo 'Payment: Not eligible (not winning)';
                                            } elseif ($bid['effective_status'] !== 'Ended') {
                                                echo 'Payment: Not eligible (auction still active)';
                                            }
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p><a href="dashboard_bidder.php" class="btn btn-action">Back to Dashboard</a></p>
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