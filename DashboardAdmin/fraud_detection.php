<?php
session_start();
require_once '../config/db_connect.php';

// Redirect non-admin users or unauthenticated users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Unknown User'; // Fallback for username

// Fetch flagged bids with error handling
try {
    $stmt = $pdo->query("
        SELECT 
            b.id, 
            b.item_id, 
            b.bidder_id, 
            b.bid_amount, 
            b.bid_time, 
            i.name AS item_name, 
            i.current_bid, 
            u.username AS bidder,
            i.seller_id,
            u2.username AS seller_username,
            u2.verification_status,
            u2.verification_photo,
            CASE 
                WHEN b.bid_amount > i.starting_bid * 3 THEN 'High Bid Amount'
                WHEN EXISTS (
                    SELECT 1 
                    FROM bids b2 
                    WHERE b2.bidder_id = b.bidder_id 
                    AND b2.item_id = b.item_id 
                    AND b2.bid_time > b.bid_time 
                    AND b2.bid_time < b.bid_time + INTERVAL 2 MINUTE
                    AND b2.id != b.id
                ) THEN 'Rapid Bidding'
                WHEN i.seller_id IN (
                    SELECT id FROM users WHERE verification_status IN ('Not Submitted', 'Rejected')
                ) THEN 'Unverified Seller'
                ELSE 'Unknown'
            END AS fraud_reason
        FROM bids b
        JOIN items i ON b.item_id = i.id
        JOIN users u ON b.bidder_id = u.id
        JOIN users u2 ON i.seller_id = u2.id
        WHERE b.bid_amount > i.starting_bid * 3
           OR EXISTS (
               SELECT 1 
               FROM bids b2 
               WHERE b2.bidder_id = b.bidder_id 
               AND b2.item_id = b.item_id 
               AND b2.bid_time > b.bid_time 
               AND b2.bid_time < b.bid_time + INTERVAL 2 MINUTE
               AND b2.id != b.id
           )
           OR i.seller_id IN (
               SELECT id FROM users WHERE verification_status IN ('Not Submitted', 'Rejected')
           )
        ORDER BY b.bid_time DESC
    ");
    $flagged_bids = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching flagged bids: " . $e->getMessage());
    $flagged_bids = [];
}

// Fetch unverified users if no flagged bids
$unverified_users = [];
if (empty($flagged_bids)) {
    try {
        $stmt = $pdo->query("
            SELECT id, username, verification_status, verification_photo
            FROM users
            WHERE verification_status IN ('Not Submitted', 'Rejected')
            AND role = 'Seller'
        ");
        $unverified_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching unverified users: " . $e->getMessage());
        $unverified_users = [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bid_id = filter_input(INPUT_POST, 'bid_id', FILTER_SANITIZE_NUMBER_INT);
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $seller_id = filter_input(INPUT_POST, 'seller_id', FILTER_SANITIZE_NUMBER_INT);

    try {
        $pdo->beginTransaction(); // Start transaction for consistency

        if ($action === 'suspend_user') {
            $stmt = $pdo->prepare("UPDATE users SET status = 'Suspended' WHERE id = (SELECT bidder_id FROM bids WHERE id = ?)");
            $stmt->execute([$bid_id]);
            $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_user_id, timestamp) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], 'suspend_user', $bid_id]);
            $_SESSION['success'] = "User suspended successfully.";
        } elseif ($action === 'cancel_bid') {
            $stmt = $pdo->prepare("
                SELECT b.item_id, b.bid_amount, i.current_bid, i.current_bidder_id, b.bidder_id, i.starting_bid
                FROM bids b 
                JOIN items i ON b.item_id = i.id 
                WHERE b.id = ?
            ");
            $stmt->execute([$bid_id]);
            $bid = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($bid) {
                $stmt = $pdo->prepare("
                    SELECT MAX(bid_amount) AS max_bid, bidder_id 
                    FROM bids 
                    WHERE item_id = ? AND id != ?
                    GROUP BY item_id
                ");
                $stmt->execute([$bid['item_id'], $bid_id]);
                $prev_bid = $stmt->fetch(PDO::FETCH_ASSOC);

                $new_bid = $prev_bid['max_bid'] ?: $bid['starting_bid'];
                $new_bidder_id = $prev_bid['bidder_id'] ?: null;

                $stmt = $pdo->prepare("UPDATE items SET current_bid = ?, current_bidder_id = ? WHERE id = ?");
                $stmt->execute([$new_bid, $new_bidder_id, $bid['item_id']]);

                $stmt = $pdo->prepare("DELETE FROM bids WHERE id = ?");
                $stmt->execute([$bid_id]);
                $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_user_id, timestamp) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$_SESSION['user_id'], 'cancel_bid', $bid_id]);
                $_SESSION['success'] = "Bid cancelled successfully.";
            } else {
                throw new Exception("Bid not found.");
            }
        } elseif ($action === 'approve_verification') {
            $stmt = $pdo->prepare("UPDATE users SET verification_status = 'Approved' WHERE id = ?");
            $stmt->execute([$seller_id]);
            $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_user_id, timestamp) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], 'approve_verification', $seller_id]);
            $_SESSION['success'] = "Seller verification approved.";
        } elseif ($action === 'reject_verification') {
            $stmt = $pdo->prepare("UPDATE users SET verification_status = 'Rejected' WHERE id = ?");
            $stmt->execute([$seller_id]);
            $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_user_id, timestamp) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], 'reject_verification', $seller_id]);
            $_SESSION['success'] = "Seller verification rejected.";
        }

        $pdo->commit(); // Commit transaction
    } catch (PDOException | Exception $e) {
        $pdo->rollBack(); // Roll back on error
        $_SESSION['error'] = "Action failed: " . $e->getMessage();
    }
    header("Location: fraud_detection.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fraud Detection - Canonigo Auction Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom right, #1a0000, #660000, #ff3300);
            font-family: Arial, sans-serif;
            color: white;
        }

        .wrapper {
            display: flex;
        }

        .sidebar {
            width: 200px;
            background-color: #330000;
            padding: 20px;
            height: 100vh;
        }

        .sidebar h2 {
            color: #ff6600;
        }

        .sidebar-nav ul {
            list-style: none;
            padding: 0;
        }

        .sidebar-nav li {
            margin: 10px 0;
        }

        .sidebar-nav a {
            color: white;
            text-decoration: none;
        }

        .main-content {
            flex: 1;
            padding: 20px;
        }

        .card {
            background: rgba(0, 0, 0, 0.7);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(255, 80, 0, 0.5);
        }

        .auction-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 20px;
        }

        .auction-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border: 1px solid #ff4400;
            border-radius: 10px;
        }

        .btn-action {
            background: #ff3300;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 5px;
        }

        .fraud-reason {
            font-weight: bold;
            padding: 6px 10px;
            border-radius: 8px;
            display: inline-block;
            font-size: 13px;
            margin-top: 5px;
            text-shadow: 1px 1px 3px black;
        }

        .high-bid {
            background: linear-gradient(to right, #ff0000, #ff6600);
            color: white;
        }

        .rapid-bid {
            background: linear-gradient(to right, #ffff00, #ff6600);
            color: black;
        }

        .unverified-seller {
            background: linear-gradient(to right, #ff9900, #ff3300);
            color: white;
        }

        .unknown-bid {
            background: linear-gradient(to right, #555, #990000);
            color: white;
        }

        .success, .error {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .success {
            background-color: #28a745;
        }

        .error {
            background-color: #dc3545;
        }

        a.btn-action {
            display: inline-block;
            margin-top: 15px;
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
                <li><a href="manage_auctions.php">Manage Auctions</a></li>
                <li><a href="fraud_detection.php" class="active">Fraud Detection</a></li>
                <li><a href="../logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </nav>
    </aside>
    <main class="main-content">
        <div class="card">
            <h2>Fraud Detection, <?php echo htmlspecialchars($username); ?>!</h2>
            <?php if (isset($_SESSION['error'])): ?>
                <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['success'])): ?>
                <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <h3>Suspicious Activities</h3>
            <?php if (empty($flagged_bids) && empty($unverified_users)): ?>
                <p>No suspicious activities or unverified sellers detected.</p>
                //list here the users where is_Verify is false
            <?php else: ?>
                <?php if (!empty($flagged_bids)): ?>
                    <div class="auction-grid">
                        <?php foreach ($flagged_bids as $bid): ?>
                            <div class="auction-card">
                                <h4><?php echo htmlspecialchars($bid['item_name']); ?></h4>
                                <p>Bidder: <?php echo htmlspecialchars($bid['bidder']); ?></p>
                                <p>Seller: <?php echo htmlspecialchars($bid['seller_username']); ?></p>
                                <p>Bid Amount: $<?php echo number_format($bid['bid_amount'], 2); ?></p>
                                <p>Current Bid: $<?php echo number_format($bid['current_bid'], 2); ?></p>
                                <p>Bid Time: <?php echo htmlspecialchars($bid['bid_time']); ?></p>
                                <p>
                                    Fraud Reason: 
                                    <?php
                                    $fraud_reason_classes = [
                                        'High Bid Amount' => 'high-bid',
                                        'Rapid Bidding' => 'rapid-bid',
                                        'Unverified Seller' => 'unverified-seller',
                                        'Unknown' => 'unknown-bid'
                                    ];
                                    $fraud_class = $fraud_reason_classes[$bid['fraud_reason']] ?? 'unknown-bid';
                                    ?>
                                    <span class="fraud-reason <?php echo htmlspecialchars($fraud_class, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($bid['fraud_reason'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </p>
                                <?php if ($bid['fraud_reason'] === 'Unverified Seller'): ?>
                                    <p>Verification Status: <?php echo htmlspecialchars($bid['verification_status']); ?></p>
                                    <?php if ($bid['verification_photo']): ?>
                                        <p><a href="../uploads/verification/<?php echo htmlspecialchars($bid['verification_photo']); ?>" target="_blank">View Seller Photo</a></p>
                                        <?php if ($bid['verification_status'] === 'Pending'): ?>
                                            <form method="POST">
                                                <input type="hidden" name="bid_id" value="<?php echo $bid['id']; ?>">
                                                <input type="hidden" name="seller_id" value="<?php echo $bid['seller_id']; ?>">
                                                <button type="submit" name="action" value="approve_verification" class="btn-action" onclick="return confirm('Approve seller verification?');">Approve Verification</button>
                                                <button type="submit" name="action" value="reject_verification" class="btn-action" onclick="return confirm('Reject seller verification?');">Reject Verification</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <form method="POST">
                                    <input type="hidden" name="bid_id" value="<?php echo $bid['id']; ?>">
                                    <button type="submit" name="action" value="suspend_user" class="btn-action" onclick="return confirm('Suspend user?');">Suspend User</button>
                                    <button type="submit" name="action" value="cancel_bid" class="btn-action" onclick="return confirm('Cancel this bid?');">Cancel Bid</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($unverified_users)): ?>
                    <h3>Unverified Sellers</h3>
                    <div class="auction-grid">
                        <?php foreach ($unverified_users as $user): ?>
                            <div class="auction-card">
                                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                                <p>Verification Status: <?php echo htmlspecialchars($user['verification_status']); ?></p>
                                <?php if ($user['verification_photo']): ?>
                                    <p><a href="../uploads/verification/<?php echo htmlspecialchars($user['verification_photo']); ?>" target="_blank">View Seller Photo</a></p>
                                    <?php if ($user['verification_status'] === 'Pending'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="seller_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" name="action" value="approve_verification" class="btn-action" onclick="return confirm('Approve seller verification?');">Approve Verification</button>
                                            <button type="submit" name="action" value="reject_verification" class="btn-action" onclick="return confirm('Reject seller verification?');">Reject Verification</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <form method="POST">
                                    <input type="hidden" name="seller_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="suspend_user" class="btn-action" onclick="return confirm('Suspend user?');">Suspend User</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <a href="dashboard_admin.php" class="btn-action">Back to Dashboard</a>
        </div>
    </main>
</div>
</body>
</html>