<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Bidder') {
    $_SESSION['error'] = "You must be logged in as a bidder to make a payment.";
    header("Location: ../login.php");
    exit;
}

$bidder_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

    if (!$item_id || !$amount || $amount <= 0) {
        $_SESSION['error'] = "Invalid payment details.";
        error_log("Payment failed: Invalid details for item $item_id by bidder $bidder_id");
        header("Location: my_bids.php");
        exit;
    }

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Lock the item row
        $stmt = $pdo->prepare("
            SELECT 
                id, 
                name, 
                seller_id, 
                current_bid, 
                current_bidder_id, 
                status, 
                end_time
            FROM items 
            WHERE id = ? AND current_bidder_id = ? AND end_time < NOW()
            FOR UPDATE
        ");
        $stmt->execute([$item_id, $bidder_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            $pdo->rollBack();
            $_SESSION['error'] = "You are not the winner of this auction or the auction has not ended.";
            error_log("Payment failed: Bidder $bidder_id not winner or auction not ended for item $item_id. Current bidder: " . ($item['current_bidder_id'] ?? 'none'));
            header("Location: my_bids.php");
            exit;
        }

        // Check if payment already exists
        $stmt = $pdo->prepare("
            SELECT payment_status 
            FROM payments 
            WHERE item_id = ? AND bidder_id = ?
        ");
        $stmt->execute([$item_id, $bidder_id]);
        $existing_payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_payment && $existing_payment['payment_status'] === 'Completed') {
            $pdo->rollBack();
            $_SESSION['error'] = "Payment for this item has already been completed.";
            header("Location: my_bids.php");
            exit;
        }

        // Validate amount
        if (abs($amount - $item['current_bid']) > 0.01) {
            $pdo->rollBack();
            $_SESSION['error'] = "Payment amount does not match the winning bid.";
            error_log("Payment failed: Amount $amount does not match current_bid {$item['current_bid']} for item $item_id");
            header("Location: my_bids.php");
            exit;
        }

        // Record payment
        $payment_status = 'Completed'; // Mock payment; replace with gateway in production
        $stmt = $pdo->prepare("
            INSERT INTO payments (bidder_id, item_id, amount, payment_status, payment_time)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$bidder_id, $item_id, $amount, $payment_status]);

        // Update item status
        $stmt = $pdo->prepare("UPDATE items SET status = 'Paid' WHERE id = ?");
        $stmt->execute([$item_id]);

        // Commit transaction
        $pdo->commit();

        $_SESSION['success'] = "Payment of $" . number_format($amount, 2) . " for {$item['name']} completed successfully!";
        error_log("Payment successful: Bidder $bidder_id paid $amount for item $item_id");
        header("Location: my_bids.php");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Payment failed: " . $e->getMessage();
        error_log("Payment error for item $item_id by bidder $bidder_id: " . $e->getMessage());
        header("Location: my_bids.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Invalid request.";
    header("Location: my_bids.php");
    exit;
}
?>