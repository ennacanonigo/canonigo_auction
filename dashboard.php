<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Canonigo Auction Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container dashboard">
        <h2>Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
        <p>Your role: <?php echo htmlspecialchars($role); ?></p>
        <p>Auction features for <?php echo htmlspecialchars($role); ?> will be available soon.</p>
        <a href="logout.php" class="btn btn-logout">Logout</a>
    </div>
</body>
</html>