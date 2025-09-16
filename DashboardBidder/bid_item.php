<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Bidder') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_bid'])) {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    $bid_amount = filter_input(INPUT_POST, 'bid_amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $bidder_id = $_SESSION['user_id'];

    try {
        // Fetch item details
        $stmt = $pdo->prepare("SELECT starting_bid, current_bid, end_time, status, current_bidder_id FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            $_SESSION['error'] = "Item not found.";
            header("Location: dashboard_bidder.php");
            exit;
        }

        // Validate auction status and time-lock
        if ($item['status'] !== 'Active' || new DateTime($item['end_time']) < new DateTime()) {
            $_SESSION['error'] = "This auction has ended or is not active.";
            header("Location: dashboard_bidder.php");
            exit;
        }

        // Validate bid amount
        $min_bid = $item['current_bid'] ? $item['current_bid'] + 0.01 : $item['starting_bid'];
        if ($bid_amount < $min_bid) {
            $_SESSION['error'] = "Bid must be higher than the current bid or starting bid.";
            header("Location: dashboard_bidder.php");
            exit;
        }

        // Prevent rapid successive bids (basic fraud detection)
        $stmt = $pdo->prepare("SELECT bid_time FROM bids WHERE bidder_id = ? AND item_id = ? ORDER BY bid_time DESC LIMIT 1");
        $stmt->execute([$bidder_id, $item_id]);
        $last_bid = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($last_bid && (strtotime('now') - strtotime($last_bid['bid_time'])) < 5) { // 5-second cooldown
            $_SESSION['error'] = "Please wait a few seconds before placing another bid.";
            header("Location: dashboard_bidder.php");
            exit;
        }

        // Start transaction
        $pdo->beginTransaction();

        // Insert bid into bids table
        $stmt = $pdo->prepare("INSERT INTO bids (item_id, bidder_id, bid_amount, bid_time) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$item_id, $bidder_id, $bid_amount]);

        // Update item with new highest bid and bidder
        $stmt = $pdo->prepare("UPDATE items SET current_bid = ?, current_bidder_id = ? WHERE id = ?");
        $stmt->execute([$bid_amount, $bidder_id, $item_id]);

        $pdo->commit();
        $_SESSION['success'] = "Bid placed successfully!";
        header("Location: dashboard_bidder.php");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error placing bid: " . $e->getMessage();
        header("Location: dashboard_bidder.php");
        exit;
    }
} else {
    header("Location: dashboard_bidder.php");
    exit;
}
?>