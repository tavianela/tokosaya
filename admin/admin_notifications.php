<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$error = '';

// Handle marking notification as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notif_id = (int)$_POST['notif_id'];
    try {
        $stmt_mark_read = $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?");
        $stmt_mark_read->execute([$notif_id]);
        $message = 'Notification marked as read.';
    } catch (PDOException $e) {
        error_log("Error marking admin notification as read: " . $e->getMessage());
        $error = 'Failed to mark notification as read.';
    }
}

// Fetch all admin notifications
try {
    $stmt = $pdo->query("SELECT * FROM admin_notifications ORDER BY created_at DESC");
    $notifications = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching admin notifications: " . $e->getMessage());
    $error = '';
    $notifications = [];
}

// Fetch all order reviews
try {
    $stmt = $pdo->prepare("
        SELECT
            ur.id AS review_id,
            u.name AS buyer_name,
            u.email AS buyer_email,
            ur.rating AS review_rating,
            ur.comment AS review_comment,
            ur.created_at AS review_date,
            GROUP_CONCAT(p.name SEPARATOR ', ') AS product_names
        FROM
            order_reviews ur
        JOIN
            orders o ON ur.order_id = o.id
        JOIN
            users u ON ur.user_id = u.id
        LEFT JOIN
            order_items oi ON o.id = oi.order_id
        LEFT JOIN
            products p ON oi.product_id = p.id
        GROUP BY
            ur.id, u.email, ur.rating, ur.comment, ur.created_at, u.name
        ORDER BY
            ur.created_at DESC
    ");
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching order reviews: " . $e->getMessage());
    $reviews = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Notifications - LUMPIEZ Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .wrapper {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #5F9EA0; /* Banana Leaf Green */
            color: white;
            padding: 20px;
            flex-shrink: 0;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 10px 0;
        }
        .sidebar a:hover {
            background-color: #4CAF50;
            border-radius: 5px;
            padding-left: 10px;
        }
        .content {
            flex-grow: 1;
            padding: 20px;
        }
        .navbar-brand {
            color: white !important;
            font-weight: 700;
        }
        .card-header {
            background-color: #FDFD96;
            color: #5F9EA0;
            font-weight: 600;
        }
        .btn-primary {
            background-color: #5F9EA0;
            border-color: #5F9EA0;
        }
        .btn-primary:hover {
            background-color: #4CAF50;
            border-color: #4CAF50;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="sidebar">
            <?php include 'includes/sidebar.php'; ?>
        </div>

        <!-- Page Content -->
        <div class="content">


            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Selamat Datang, Admin <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
                </div>
                <h1 class="mt-4">Admin Notifications</h1>
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>


                <div class="card mb-4">
                    <div class="card-header">
                        Ulasan Pelanggan
                    </div>
                    <div class="card-body">
                        <?php if (empty($reviews)): ?>
                            <div class="alert alert-info" role="alert">
                                Belum ada ulasan pelanggan yang diterima.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nama Pembeli</th>
                                            <th>Ulasan</th>
                                            <th>Rating</th>
                                            <th>Produk Dibeli</th>
                                            <th>Tanggal Ulasan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reviews as $review): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($review['buyer_name']); ?></td>
                                                <td><?= htmlspecialchars($review['review_comment']); ?></td>
                                                <td><?= htmlspecialchars($review['review_rating']); ?>/5</td>
                                                <td><?= htmlspecialchars($review['product_names']); ?></td>
                                                <td><?= htmlspecialchars(date('d M Y, H:i', strtotime($review['review_date']))); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>