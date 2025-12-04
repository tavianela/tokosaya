<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

include '../config/database.php';

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = htmlspecialchars($_POST['new_status'], ENT_QUOTES, 'UTF-8');

    try {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$new_status, $order_id]);
        $_SESSION['message'] = "Status pesanan #" . $order_id . " berhasil diperbarui menjadi " . $new_status . ".";
        $_SESSION['message_type'] = "success";
        
        // TODO: Implement a proper notification system (e.g., email, WhatsApp, or in-app)
        // For now, we can create a simple in-app notification
        $stmt_user = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
        $stmt_user->execute([$order_id]);
        $user_id = $stmt_user->fetchColumn();

        if ($user_id) {
            $notification_message = "Status pesanan Anda #" . $order_id . " telah diperbarui menjadi: " . $new_status;
            $stmt_notif = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt_notif->execute([$user_id, $notification_message]);
        }

    } catch (PDOException $e) {
        $_SESSION['message'] = "Gagal memperbarui status pesanan: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
        error_log("Admin order status update error: " . $e->getMessage());
    }
    header('Location: manage_orders.php');
    exit();
}

// Fetch orders
$filter_status = isset($_GET['status']) ? htmlspecialchars($_GET['status'], ENT_QUOTES, 'UTF-8') : 'all';
$sql = "SELECT * FROM orders";
$params = [];

if ($filter_status !== 'all') {
    $sql .= " WHERE order_status = ?";
    $params[] = $filter_status;
}
$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching orders for admin: " . $e->getMessage());
    $orders = [];
}

$order_statuses_options = ['Pesanan diterima', 'Sedang dibuat', 'Dalam pengantaran', 'Selesai', 'Dibatalkan'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - LUMPIEZ Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: #5F9EA0; color: white; padding: 20px; flex-shrink: 0; }
        .sidebar a { color: white; text-decoration: none; display: block; padding: 10px 0; }
        .sidebar a:hover { background-color: #4CAF50; border-radius: 5px; padding-left: 10px; }
        .content { flex-grow: 1; padding: 20px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manajemen Pesanan</h2>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    Daftar Semua Pesanan
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="filterStatus" class="form-label">Filter Status:</label>
                        <select class="form-select" id="filterStatus" onchange="window.location.href='manage_orders.php?status=' + this.value;">
                            <option value="all" <?php echo ($filter_status == 'all') ? 'selected' : ''; ?>>Semua</option>
                            <?php foreach ($order_statuses_options as $status_option): ?>
                                <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo ($filter_status == $status_option) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($status_option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($order['id']); ?></td>
                                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                            <td>Rp <?php echo number_format($order['total_amount'], 2, ',', '.'); ?></td>
                                            <td>
                                                <form action="manage_orders.php" method="post" class="d-flex">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <select name="new_status" class="form-select form-select-sm me-2">
                                                        <?php foreach ($order_statuses_options as $status_option): ?>
                                                            <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo ($order['order_status'] == $status_option) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($status_option); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="update_order_status" class="btn btn-sm btn-primary">Update</button>
                                                </form>
                                            </td>
                                            <td><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <a href="../order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-info btn-sm" target="_blank">Lihat Detail</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Tidak ada pesanan ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
