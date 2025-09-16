<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$admin_id = $_SESSION['user_id'];

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_SANITIZE_NUMBER_INT);
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);

    if (!$user_id || !$action) {
        $_SESSION['error'] = "Invalid user or action.";
        header("Location: manage_users.php");
        exit;
    }

    if ($user_id == $admin_id) {
        $_SESSION['error'] = "You cannot perform actions on your own account.";
        header("Location: manage_users.php");
        exit;
    }

    try {
        $has_status = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'")->rowCount() > 0;
        if ($action === 'suspend' && $has_status) {
            $stmt = $pdo->prepare("UPDATE users SET status = 'Suspended' WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['success'] = "User suspended successfully.";
            error_log("Admin $admin_id suspended user ID $user_id");
        } elseif ($action === 'activate' && $has_status) {
            $stmt = $pdo->prepare("UPDATE users SET status = 'Active' WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['success'] = "User activated successfully.";
            error_log("Admin $admin_id activated user ID $user_id");
        } elseif ($action === 'delete') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM bids WHERE bidder_id = ?");
            $stmt->execute([$user_id]);
            $stmt = $pdo->prepare("DELETE FROM items WHERE seller_id = ?");
            $stmt->execute([$user_id]);
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $pdo->commit();
            $_SESSION['success'] = "User and their data deleted successfully.";
            error_log("Admin $admin_id deleted user ID $user_id");
        } else {
            $_SESSION['error'] = $has_status ? "Invalid action." : "Status actions unavailable; status column missing.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Action failed: " . $e->getMessage();
        error_log("User action error for user ID $user_id: " . $e->getMessage());
    }
    header("Location: manage_users.php");
    exit;
}

// Fetch all users
try {
    $query = "SELECT id, username, email, role";
    $has_status = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'")->rowCount() > 0;
    if ($has_status) {
        $query .= ", status";
    }
    if ($pdo->query("SHOW COLUMNS FROM users LIKE 'created_at'")->rowCount() > 0) {
        $query .= ", created_at";
    }
    $query .= " FROM users ORDER BY id DESC";
    $stmt = $pdo->query($query);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Failed to fetch users: " . $e->getMessage();
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Canonigo Auction Platform</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(to bottom right, #7b0202, #ff4500, #ffa500);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }
        .auction-card {
            background-color: #ffe5b4;
            border: 2px solid #ff7f50;
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 4px 12px rgba(255, 69, 0, 0.4);
        }
        .btn-action {
            background: #ff4500;
            border: none;
            color: white;
            padding: 8px 12px;
            margin-top: 8px;
            cursor: pointer;
            border-radius: 8px;
            transition: 0.3s ease;
        }
        .btn-action:hover {
            background: #cc3300;
            box-shadow: 0 0 10px rgba(255, 140, 0, 0.6);
        }
        .sidebar {
            background-color: #4b0000;
            color: #fff8dc;
            width: 220px;
            padding: 20px;
            height: 100vh;
        }
        .sidebar-header h2 {
            color: #ffa500;
            margin-bottom: 20px;
        }
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
        }
        .sidebar-nav ul li {
            margin-bottom: 12px;
        }
        .sidebar-nav ul li a {
            color: #ffd700;
            text-decoration: none;
            font-weight: bold;
        }
        .sidebar-nav ul li a.active,
        .sidebar-nav ul li a:hover {
            background: #ff6347;
            padding: 5px 10px;
            border-radius: 5px;
        }
        .main-content {
            margin-left: 240px;
            padding: 20px;
        }
        .card {
            background: #fffaf0;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(255, 99, 71, 0.3);
        }
        .auction-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .error {
            color: red;
            font-weight: bold;
        }
        .success {
            color: green;
            font-weight: bold;
        }
        .btn-logout {
            display: inline-block;
            margin-top: 20px;
            background: #b22222;
            padding: 10px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
        }
        .btn-logout:hover {
            background: #8b0000;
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
                    <li><a href="manage_users.php" class="active">Manage Users</a></li>
                    <li><a href="manage_auctions.php">Manage Auctions</a></li>
                    <li><a href="fraud_detection.php">Fraud Detection</a></li>
                    <li><a href="../logout.php" class="btn-logout">Logout</a></li>
                </ul>
            </nav>
        </aside>
        <main class="main-content">
            <div class="card">
                <h2>Manage Users, <?php echo htmlspecialchars($username); ?>!</h2>
                <?php if (isset($_SESSION['error'])): ?>
                    <p class="error"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['success'])): ?>
                    <p class="success"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                <h3>User Management</h3>
                <?php if (empty($users)): ?>
                    <p>No users found.</p>
                <?php else: ?>
                    <div class="auction-grid">
                        <?php foreach ($users as $user): ?>
                            <div class="auction-card">
                                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                                <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
                                <p>Role: <?php echo htmlspecialchars($user['role']); ?></p>
                                <?php if ($has_status): ?>
                                    <p>Status: <?php echo htmlspecialchars($user['status']); ?></p>
                                <?php endif; ?>
                                <p>Joined: <?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></p>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if ($has_status): ?>
                                        <?php if ($user['status'] === 'Active'): ?>
                                            <button type="submit" name="action" value="suspend" class="btn btn-action" onclick="return confirm('Are you sure you want to suspend this user?');">Suspend</button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="activate" class="btn btn-action" onclick="return confirm('Are you sure you want to activate this user?');">Activate</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="btn btn-action" onclick="return confirm('Are you sure you want to delete this user?');">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p><a href="dashboard_admin.php" class="btn btn-action">Back to Dashboard</a></p>
            </div>
        </main>
    </div>
</body>
</html>
