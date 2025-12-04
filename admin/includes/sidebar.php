<?php
session_start();
require_once '../config/database.php'; // Include database connection

$admin_notification_count = 0;
if (isset($_SESSION['admin_id'])) {
    try {
        $stmt_admin_notif_count = $pdo->prepare("SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0");
        $stmt_admin_notif_count->execute();
        $admin_notification_count = $stmt_admin_notif_count->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error fetching admin notification count: " . $e->getMessage());
        // Keep $admin_notification_count = 0
    }
}
?>
<nav class="sidebar">
    <h3 class="navbar-brand mb-4">LUMPIEZ Admin</h3>
    <ul class="list-unstyled">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="../menu.php" target="_blank">Lihat Menu Produk (Web)</a></li>
        <li><a href="products.php">Manajemen Produk</a></li>
        <li><a href="manage_orders.php">Manajemen Pesanan</a></li>
        <li>
            <a href="admin_notifications.php">
                Notifikasi Admin
                <?php if ($admin_notification_count > 0): ?>
                    <span class="badge bg-danger"><?php echo $admin_notification_count; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>