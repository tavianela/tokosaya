<?php
session_start();
include 'config/database.php';
include 'includes/header.php';

$order = null;
$order_items = [];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id = $_SESSION['user_id'] ?? null; // Get logged-in user ID

$existing_review = null; // To store existing review for this order

if ($order_id > 0) {
    try {
        // Fetch order details
        $stmt = $pdo->prepare("SELECT o.*, u.email as user_email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if ($order) {
            // Fetch order items
            $stmt_items = $pdo->prepare("SELECT oi.*, p.name as product_name, p.image as product_image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt_items->execute([$order_id]);
            $order_items = $stmt_items->fetchAll();

            // Check for existing review if user is logged in and order belongs to them
            if ($user_id && $order['user_id'] == $user_id) {
                $stmt_review = $pdo->prepare("SELECT * FROM order_reviews WHERE order_id = ? AND user_id = ?");
                $stmt_review->execute([$order_id, $user_id]);
                $existing_review = $stmt_review->fetch(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        error_log("Error fetching order details: " . $e->getMessage());
        $_SESSION['message'] = "Terjadi kesalahan saat mengambil detail pesanan.";
        $_SESSION['message_type'] = "danger";
    }
} else {
    $_SESSION['message'] = "ID Pesanan tidak valid.";
    $_SESSION['message_type'] = "danger";
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$user_id) {
        $_SESSION['message'] = "Anda harus login untuk memberikan ulasan.";
        $_SESSION['message_type'] = "danger";
        header('Location: login.php');
        exit();
    }

    if ($order && $order['user_id'] == $user_id && $order['order_status'] === 'Selesai') {
        $rating = filter_var($_POST['rating'] ?? 0, FILTER_VALIDATE_INT);
        $comment = filter_var($_POST['comment'] ?? '', FILTER_SANITIZE_STRING);

        if ($rating < 1 || $rating > 5) {
            $_SESSION['message'] = "Rating harus antara 1 dan 5.";
            $_SESSION['message_type'] = "danger";
        } elseif (empty($comment)) {
            $_SESSION['message'] = "Komentar tidak boleh kosong.";
            $_SESSION['message_type'] = "danger";
        } else {
            try {
                if ($existing_review) {
                    // Update existing review
                    $stmt_update_review = $pdo->prepare("UPDATE order_reviews SET rating = ?, comment = ? WHERE id = ?");
                    $stmt_update_review->execute([$rating, $comment, $existing_review['id']]);
                    $_SESSION['message'] = "Ulasan Anda berhasil diperbarui!";
                } else {
                    // Insert new review
                    $stmt_insert_review = $pdo->prepare("INSERT INTO order_reviews (order_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
                    $stmt_insert_review->execute([$order_id, $user_id, $rating, $comment]);
                    $_SESSION['message'] = "Terima kasih atas ulasan Anda!";

                    // --- Admin notification logic ---
                    $admin_message = "Ulasan baru untuk Pesanan #{$order_id} dari Pengguna ID: {$user_id}. Rating: {$rating}/5. Komentar: " . substr($comment, 0, 100) . (strlen($comment) > 100 ? '...' : '');
                    $admin_link = "admin/manage_orders.php?order_id={$order_id}"; // Link to order in admin panel

                    $stmt_admin_notif = $pdo->prepare("INSERT INTO admin_notifications (message, link, is_read) VALUES (?, ?, 0)");
                    $stmt_admin_notif->execute([$admin_message, $admin_link]);
                    // --- End admin notification logic ---
                }
                $_SESSION['message_type'] = "success";
                header('Location: order_status.php?order_id=' . $order_id);
                exit();
            } catch (PDOException $e) {
                error_log("Error submitting review: " . $e->getMessage());
                $_SESSION['message'] = "Terjadi kesalahan saat menyimpan ulasan.";
                $_SESSION['message_type'] = "danger";
            }
        }
    } else {
        $_SESSION['message'] = "Anda tidak dapat memberikan ulasan untuk pesanan ini.";
        $_SESSION['message_type'] = "danger";
    }
    header('Location: order_status.php?order_id=' . $order_id);
    exit();
}

// Define order statuses and their display names/icons
$statuses = [
    'Pesanan diterima' => ['label' => 'Pesanan Diterima', 'icon' => '🧾'],
    'Sedang dibuat' => ['label' => 'Sedang Dibuat', 'icon' => '👩‍🍳'],
    'Dalam pengantaran' => ['label' => 'Dalam Pengantaran', 'icon' => '🚴‍♂️'],
    'Selesai' => ['label' => 'Selesai', 'icon' => '🍴']
];

$current_status_index = -1;
if ($order) {
    $order_status_keys = array_keys($statuses);
    $current_status_index = array_search($order['order_status'], $order_status_keys);
}
?>

<main class="container my-5">
    <h2 class="text-center mb-4">Status Pesanan Anda</h2>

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

    <?php if ($order): ?>
        <div class="card mb-4">
            <div class="card-header">
                Detail Pesanan
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Nama Pelanggan:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                        <p><strong>Email Pelanggan:</strong> <?php echo htmlspecialchars($order['user_email']); ?></p>
                        <p><strong>Nomor WhatsApp:</strong> <?php echo htmlspecialchars($order['whatsapp_number']); ?></p>
                        <p><strong>Alamat Pengiriman:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                        <p><strong>Metode Pemesanan:</strong> <?php echo htmlspecialchars($order['order_method']); ?></p>
                        <p><strong>Total Pembayaran:</strong> Rp <?php echo number_format($order['total_amount'], 2, ',', '.'); ?></p>
                        <p><strong>Tanggal Pesan:</strong> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                        <p><strong>Status Saat Ini:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($order['order_status']); ?></span></p>
                    </div>
                </div>

                <hr>

                <h5>Item Pesanan:</h5>
                <ul class="list-group mb-3">
                    <?php foreach ($order_items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between lh-sm">
                            <div>
                                <h6 class="my-0"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                <small class="text-muted">Jumlah: <?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price_at_order'], 2, ',', '.'); ?></small>
                                <?php if (!empty($item['notes'])): ?>
                                    <br><small class="text-muted">Catatan: <?php echo htmlspecialchars($item['notes']); ?></small>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted">Rp <?php echo number_format($item['price_at_order'] * $item['quantity'], 2, ',', '.'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <hr>

                <h5>Lacak Pesanan:</h5>
                <div class="progress-bar-container mb-4">
                    <div class="line">
                        <div class="line-fill" style="width: <?php echo ($current_status_index + 1) / count($statuses) * 100; ?>%;"></div>
                    </div>
                    <?php
                    $i = 0;
                    foreach ($statuses as $key => $status_info):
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

                <div class="text-center mt-4">
                    <?php if (!empty($order['tracking_number'])): ?>
                        <p><strong>Nomor Resi:</strong> <?php echo htmlspecialchars($order['tracking_number']); ?></p>
                    <?php endif; ?>



                </div>

                <?php if ($order && $order['order_status'] === 'Selesai' && $user_id && $order['user_id'] == $user_id || isset($_GET['show_review']) && $_GET['show_review'] === 'true'): ?>
                    <hr class="my-4">
                    <h5>Ulasan Anda untuk Pesanan Ini:</h5>
                    <?php if ($existing_review): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-2 text-muted">Rating: <?php echo htmlspecialchars($existing_review['rating']); ?>/5</h6>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($existing_review['comment'])); ?></p>
                                <small class="text-muted">Diuulas pada: <?php echo date('d M Y H:i', strtotime($existing_review['created_at'])); ?></small>
                            </div>
                        </div>
                    <?php else: ?>
                        <form action="order_status.php?order_id=<?php echo $order_id; ?>" method="post">
                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating (1-5)</label>
                                <input type="number" class="form-control" id="rating" name="rating" min="1" max="5" required>
                            </div>
                            <div class="mb-3">
                                <label for="comment" class="form-label">Komentar</label>
                                <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                            </div>
                            <button type="submit" name="submit_review" class="btn btn-primary">Kirim Ulasan</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

            </div>
        </div>
    <?php else: ?>
        <h2 class="text-center mb-4">Status Pemesanan</h2>
        <div class="alert alert-warning text-center" role="alert">
            Silakan masukkan ID Pesanan yang valid untuk melihat status pemesanan Anda.
        </div>
    <?php endif; ?>
</main>

<?php
include 'includes/footer.php';
?>
