<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'config/database.php';
include 'includes/header.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt_mark_read = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt_mark_read->execute([$user_id]);
        header('Location: profile.php');
        exit();
    } catch (PDOException $e) {
        error_log("Error marking notifications as read: " . $e->getMessage());
    }
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        // If user not found, destroy session and redirect to login
        session_unset();
        session_destroy();
        $_SESSION['message'] = "Sesi tidak valid. Silakan login kembali.";
        $_SESSION['message_type'] = "danger";
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    die("Error fetching user data: " . $e->getMessage());
}

// Fetch user notifications
try {
    $stmt_notif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
    $stmt_notif->execute([$user_id]);
    $notifications = $stmt_notif->fetchAll();
} catch (PDOException $e) {
    // Don't die, just log the error
    error_log("Error fetching notifications: " . $e->getMessage());
    $notifications = [];
}

// Fetch user orders
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching orders: " . $e->getMessage());
}
?>

<main class="container my-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Profil Saya</h4>
                </div>
                <div class="card-body">
                    <p><strong>Nama:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>No. WhatsApp:</strong> <?php echo htmlspecialchars($user['whatsapp_number']); ?></p>
                    <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($user['address'])); ?></p>
                    <a href="edit_profile.php" class="btn btn-primary">Edit Profil</a>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h4>Notifikasi</h4>
                </div>
                <div class="card-body">
                    <?php if (count($notifications) > 0): ?>
                        <ul class="list-group">
                            <?php foreach ($notifications as $notification): ?>
                                <li class="list-group-item">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                    <br>
                                    <small class="text-muted"><?php echo date('d M Y, H:i', strtotime($notification['created_at'])); ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form action="profile.php" method="post" class="mt-3">
                            <button type="submit" name="mark_all_read" class="btn btn-sm btn-outline-secondary">Tandai semua sudah dibaca</button>
                        </form>
                    <?php else: ?>
                        <p>Tidak ada notifikasi baru.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Riwayat Pesanan Saya</h4>
                </div>
                <div class="card-body">
                    <?php if (count($orders) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                            <td>Rp <?php echo number_format($order['total_amount'], 2, ',', '.'); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($order['order_status']); ?></span></td>
                                            <td><a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>Anda belum memiliki riwayat pesanan.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
include 'includes/footer.php';
?>
