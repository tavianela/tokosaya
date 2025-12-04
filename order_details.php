<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'config/database.php';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: profile.php');
    exit();
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Fetch order details
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();

    if (!$order) {
        // Order not found or doesn't belong to the user
        header('Location: profile.php');
        exit();
    }

    // Fetch order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error fetching order details: " . $e->getMessage());
}
?>

<main class="container my-5">
    <div class="card">
        <div class="card-header">
            <h3 class="mb-0">Detail Pesanan #<?php echo $order['id']; ?></h3>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Informasi Pengiriman</h5>
                    <p><strong>Nama:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p><strong>No. WhatsApp:</strong> <?php echo htmlspecialchars($order['whatsapp_number']); ?></p>
                    <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                </div>
                <div class="col-md-6">
                    <h5>Detail Pesanan</h5>
                    <p><strong>Tanggal Pesan:</strong> <?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></p>
                    <p><strong>Status:</strong> <span class="badge bg-primary"><?php echo htmlspecialchars($order['order_status']); ?></span></p>
                    <p><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                    <?php if (!empty($order['tracking_number'])): ?>
                        <p><strong>Nomor Pelacakan:</strong> <?php echo htmlspecialchars($order['tracking_number']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <h5>Item Pesanan</h5>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Harga</th>
                            <th>Catatan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>Rp <?php echo number_format($item['price_at_order'], 2, ',', '.'); ?></td>
                                <td><?php echo !empty($item['notes']) ? htmlspecialchars($item['notes']) : '-'; ?></td>
                                <td>Rp <?php echo number_format($item['price_at_order'] * $item['quantity'], 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-end mt-3">
                <h4>Total: Rp <?php echo number_format($order['total_amount'], 2, ',', '.'); ?></h4>
            </div>
        </div>
        <div class="card-footer">
            <a href="profile.php" class="btn btn-secondary">Kembali ke Riwayat Pesanan</a>
        </div>
    </div>
</main>

<?php
include 'includes/footer.php';
?>
