<?php
session_start();
require_once '../config/db_connect.php';

date_default_timezone_set('America/Los_Angeles');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Bidder') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$bidder_id = $_SESSION['user_id'];

$pdo->exec("SET time_zone = '-08:00'");

// Fetch active auctions
try {
    $stmt = $pdo->prepare("
        SELECT id, name, starting_bid, current_bid, end_time, status 
        FROM items 
        WHERE status = 'Active' 
        AND (end_time > NOW() OR end_time IS NULL)
    ");
    $stmt->execute();
    $active_auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $active_auctions = [];
    error_log("Error fetching active auctions: " . $e->getMessage());
}

// Fetch payment history
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.item_id, p.amount, p.payment_status, p.payment_time, i.name
        FROM payments p
        JOIN items i ON p.item_id = i.id
        WHERE p.bidder_id = ?
        ORDER BY p.payment_time DESC
    ");
    $stmt->execute([$bidder_id]);
    $payment_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $payment_history = [];
    error_log("Error fetching payment history: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bidder Dashboard - Canonigo Auction Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                    <li><a href="dashboard_bidder.php" class="active">Dashboard</a></li>
                    <li><a href="my_bids.php">My Bids</a></li>
                    <li><a href="#payment-history">Payments</a></li>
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
                    <p>Your role: Bidder</p>

                    <!-- Active Auctions -->
                    <h3>Active Auctions</h3>
                    <?php if (empty($active_auctions)): ?>
                        <p>No active auctions available.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($active_auctions as $auction): ?>
                                <div class="auction-card">
                                    <h4><?php echo htmlspecialchars($auction['name']); ?></h4>
                                    <p>Starting Bid: $<?php echo number_format($auction['starting_bid'], 2); ?></p>
                                    <p>Current Bid: $<?php echo number_format($auction['current_bid'] ?: $auction['starting_bid'], 2); ?></p>
                                    <p>Ends: <?php echo htmlspecialchars($auction['end_time'] ?: 'Not set'); ?></p>
                                    <form method="POST" action="bid_item.php">
                                        <input type="hidden" name="item_id" value="<?php echo $auction['id']; ?>">
                                        <label for="bid_amount_<?php echo $auction['id']; ?>">Your Bid:</label>
                                        <input type="number" name="bid_amount" id="bid_amount_<?php echo $auction['id']; ?>" step="0.01" min="<?php echo ($auction['current_bid'] ?: $auction['starting_bid']) + 0.01; ?>" required>
                                        <button style="margin-top: 20px;" type="submit" name="place_bid" class="btn btn-action">Place Bid</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Payment History -->
                    <h3 id="payment-history">Payment History</h3>
                    <?php if (empty($payment_history)): ?>
                        <p>No payment history available.</p>
                    <?php else: ?>
                        <div class="auction-grid">
                            <?php foreach ($payment_history as $payment): ?>
                                <div class="auction-card">
                                    <h4><?php echo htmlspecialchars($payment['name']); ?></h4>
                                    <p>Amount: $<?php echo number_format($payment['amount'], 2); ?></p>
                                    <p>Status: <?php echo htmlspecialchars($payment['payment_status']); ?></p>
                                    <p>Payment Time: <?php echo htmlspecialchars($payment['payment_time']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- ATM Card Payment Section -->
                    <h3>Add Payment Method (ATM Card)</h3>
                    <form method="POST" action="process_payment.php" class="card-form" id="card-form">
                        <div class="form-group">
                            <label for="card_number">Card Number:</label>
                            <input type="text" name="card_number" id="card_number" maxlength="19"  placeholder="e.g., 4111 1111 1111 1111" required>
                        </div>
                        <div class="form-group">
                            <label for="card_holder">Cardholder Name:</label>
                            <input type="text" name="card_holder" id="card_holder" placeholder="e.g., John Doe" required>
                        </div>
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date:</label>
                            <input type="text" name="expiry_date" id="expiry_date" placeholder="MM/YY" pattern="\d{2}/\d{2}" required>
                        </div>
                        <div class="form-group">
                            <label for="cvv">CVV:</label>
                            <input type="password" name="cvv" id="cvv" maxlength="4" pattern="\d{3,4}" placeholder="e.g., 123" required>
                        </div>
                        <button type="submit" name="save_card" class="btn btn-action">Save Card</button>
                    </form>
                    <p id="card-result" style="margin-top: 10px;"></p>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Sidebar toggle
        document.querySelector('.toggle-sidebar').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Luhn Algorithm - Card Validation
        document.getElementById("card-form").addEventListener("submit", function (e) {
            const cardNumber = document.getElementById("card_number").value.replace(/\D/g, '');
            const result = document.getElementById("card-result");

            if (!luhnCheck(cardNumber)) {
                e.preventDefault();
                result.style.color = 'red';
                result.textContent = "❌ Invalid card number.";
            } else {
                result.style.color = 'green';
                result.textContent = "✅ Card number is valid (Luhn check passed).";
            }
        });

        function luhnCheck(cardNumber) {
            let sum = 0;
            let shouldDouble = false;

            for (let i = cardNumber.length - 1; i >= 0; i--) {
                let digit = parseInt(cardNumber.charAt(i));
                if (shouldDouble) {
                    digit *= 2;
                    if (digit > 9) digit -= 9;
                }
                sum += digit;
                shouldDouble = !shouldDouble;
            }

            return sum % 10 === 0;
        }
    </script>
</body>
</html>
