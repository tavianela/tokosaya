<?php
session_start();
include 'config/database.php';

// Redirect if user is not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Anda harus login untuk melihat riwayat pesanan Anda.";
    $_SESSION['message_type'] = "warning";
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle marking order as complete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_complete'])) {
    $order_id_to_complete = (int)$_POST['order_id_to_complete'];

    try {
        // Verify the order belongs to the logged-in user and is in 'Dalam pengantaran' status
        $stmt_check = $pdo->prepare("SELECT user_id, order_status FROM orders WHERE id = ? AND user_id = ?");
        $stmt_check->execute([$order_id_to_complete, $user_id]);
        $order_to_check = $stmt_check->fetch();

        if ($order_to_check && $order_to_check['order_status'] === 'Dalam pengantaran') {
            $stmt_update = $pdo->prepare("UPDATE orders SET order_status = 'Selesai', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt_update->execute([$order_id_to_complete]);
            $_SESSION['message'] = "Pesanan #" . $order_id_to_complete . " berhasil ditandai sebagai Selesai!";
            $_SESSION['message_type'] = "success";
            // Redirect to order_status.php to show review form
            header('Location: order_status.php?order_id=' . $order_id_to_complete . '&show_review=true');
            exit();
        } else {
            $_SESSION['message'] = "Pesanan tidak dapat ditandai sebagai Selesai.";
            $_SESSION['message_type'] = "danger";
        }
    } catch (PDOException $e) {
        error_log("Error marking order as complete: " . $e->getMessage());
        $_SESSION['message'] = "Terjadi kesalahan saat menandai pesanan sebagai Selesai.";
        $_SESSION['message_type'] = "danger";
    }
    header('Location: my_orders.php'); // Redirect back to my_orders if error or invalid
    exit();
}

include 'includes/header.php';

$user_id = $_SESSION['user_id'];
$orders = [];

try {
    // Fetch all orders for the logged-in user
    $stmt = $pdo->prepare("SELECT o.*, u.email as user_email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.user_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching user orders: " . $e->getMessage());
    $_SESSION['message'] = "Terjadi kesalahan saat mengambil riwayat pesanan Anda.";
    $_SESSION['message_type'] = "danger";
}

// Define order statuses for display
$statuses_display = [
    'Pesanan diterima' => ['label' => 'Pesanan Diterima', 'icon' => '🧾'],
    'Sedang dibuat' => ['label' => 'Sedang Dibuat', 'icon' => '👩‍🍳'],
    'Dalam pengantaran' => ['label' => 'Dalam Pengantaran', 'icon' => '🚴‍♂️'],
    'Selesai' => ['label' => 'Selesai', 'icon' => '🍴']
];
?>

<main class="container my-5">
    <h2 class="text-center my-5">Riwayat Pesanan Anda</h2>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        ?>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info text-center" role="alert">
            Anda belum memiliki riwayat pesanan. Yuk, <a href="menu.php" class="alert-link">mulai belanja</a>!
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($orders as $order): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Pesanan</h5>
                        </div>
                        <div class="card-body">
                            <p class="card-text"><strong>Tanggal Pesan:</strong> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                            <p class="card-text"><strong>Total Pembayaran:</strong> Rp <?php echo number_format($order['total_amount'], 2, ',', '.'); ?></p>
                            <p class="card-text"><strong>Metode Pemesanan:</strong> <?php echo htmlspecialchars($order['order_method']); ?></p>
                            <p class="card-text"><strong>Status:</strong>
                                <span class="badge bg-<?php
                                    if ($order['order_status'] == 'Selesai') echo 'success';
                                    else if ($order['order_status'] == 'Dibatalkan') echo 'danger';
                                    else echo 'info';
                                ?>">
                                    <?php echo htmlspecialchars($statuses_display[$order['order_status']]['label'] ?? $order['order_status']); ?>
                                    <?php if ($order['order_status'] == 'Selesai'): ?>
                                        <i class="bi bi-check-circle-fill ms-1"></i>
                                    <?php endif; ?>
                                </span>
                            </p>
                            <hr>
                            <p class="card-text"><strong>Identitas Pembeli:</strong></p>
                            <p class="card-text mb-0">Nama: <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="card-text mb-0">Email: <?php echo htmlspecialchars($order['user_email']); ?></p>
                            <p class="card-text mb-0">WhatsApp: <?php echo htmlspecialchars($order['whatsapp_number']); ?></p>
                            <p class="card-text">Alamat: <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>

                            <hr>
                            <h5>Lacak Pesanan:</h5>
                            <?php
                            $order_status_keys = array_keys($statuses_display);
                            $current_status_index = array_search($order['order_status'], $order_status_keys);
                            ?>
                            <div class="progress-bar-container mb-4">
                                <div class="line">
                                    <div class="line-fill" style="width: <?php echo ($current_status_index + 1) / count($statuses_display) * 100; ?>%;"></div>
                                </div>
                                <?php
                                $i = 0;
                                foreach ($statuses_display as $key => $status_info):
                                    $is_active = ($i <= $current_status_index);
                                ?>
                                    <div class="step <?php echo $is_active ? 'active' : ''; ?>">
                                        <div class="icon"><?php echo $status_info['icon']; ?></div>
                                        <div class="label"><?php echo $status_info['label']; ?></div>
                                    </div>
                                <?php
                                    $i++;
                                endforeach;
                                ?>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <a href="order_status.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Lihat Detail & Lacak</a>
                                <?php if ($order['order_status'] == 'Dalam pengantaran'): ?>
                                    <form action="my_orders.php" method="post" class="d-inline">
                                        <input type="hidden" name="order_id_to_complete" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="mark_as_complete" class="btn btn-sm btn-success" onclick="return confirm('Apakah Anda yakin ingin menandai pesanan ini sebagai Selesai?');">Pesanan Selesai</button>
                                    </form>
                                <?php elseif ($order['order_status'] == 'Selesai'): ?>
                                    <span class="text-success fw-bold"><i class="bi bi-check-all me-1"></i> Pesanan Selesai</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php
include 'includes/footer.php';
?>