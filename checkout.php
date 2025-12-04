<?php
session_start();
include 'config/database.php';

// Function to get product details
function getProductDetails($pdo, $product_id) {
    try {
        $stmt = $pdo->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error fetching product details: " . $e->getMessage());
        return false;
    }
}

// Redirect if user is not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Anda harus login untuk melanjutkan checkout.";
    $_SESSION['message_type'] = "warning";
    header('Location: auth.php');
    exit();
}

// Fetch user details for pre-filling the form
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT full_name, email, address, whatsapp_number FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    // User data not found, something is wrong with the session or DB
    session_unset();
    session_destroy();
    $_SESSION['message'] = "Data pengguna tidak ditemukan. Silakan login kembali.";
    $_SESSION['message_type'] = "danger";
    header('Location: login.php');
    exit();
}

include 'includes/header.php';

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    $_SESSION['message'] = "Keranjang Anda kosong, tidak bisa checkout.";
    $_SESSION['message_type'] = "warning";
    header('Location: menu.php');
    exit();
}

$total_price = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_price += $item['price'] * $item['quantity'];
}

// Handle checkout form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use user_data from session for customer_name and shipping_address if not explicitly provided
    $customer_name = $user_data['full_name']; // Use logged-in user's name
    $whatsapp_number = htmlspecialchars($_POST['whatsapp_number'], ENT_QUOTES, 'UTF-8');
    $shipping_address = $user_data['address']; // Use logged-in user's address
    $payment_method = htmlspecialchars($_POST['payment_method'], ENT_QUOTES, 'UTF-8');
    $order_method = htmlspecialchars($_POST['order_method'], ENT_QUOTES, 'UTF-8'); // Capture order method

    // Basic validation
    if (empty($whatsapp_number) || empty($payment_method) || empty($order_method)) { // Add order_method to validation
        $_SESSION['message'] = "Mohon lengkapi semua kolom yang wajib diisi.";
        $_SESSION['message_type'] = "danger";
        header('Location: checkout.php');
        exit();
    }

    try {
        $pdo->beginTransaction();

                    // Insert into orders table
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, whatsapp_number, shipping_address, payment_method, order_method, total_amount, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"); // Add order_method column
                    $stmt->execute([$user_id, $customer_name, $whatsapp_number, $shipping_address, $payment_method, $order_method, $total_price, 'Pesanan diterima']); // Add order_method value
                    $order_id = $pdo->lastInsertId();
        
                    // Update user's whatsapp_number in the users table if it's different
                    // This ensures the user's profile is updated with the latest contact info used for an order
                    if ($whatsapp_number !== $user_data['whatsapp_number']) {
                        $update_stmt = $pdo->prepare("UPDATE users SET whatsapp_number = ? WHERE id = ?");
                        $update_stmt->execute([$whatsapp_number, $user_id]);
                        // Optionally, update the session user_data as well if it's used elsewhere
                        $_SESSION['user_data']['whatsapp_number'] = $whatsapp_number;
                    }
        // Insert into order_items table and update product stock
        $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

        foreach ($_SESSION['cart'] as $product_id => $item) {
            // Check stock again before finalizing order
            $product_details = getProductDetails($pdo, $product_id); // Re-fetch to ensure latest stock
            if (!$product_details || $product_details['stock'] < $item['quantity']) {
                $pdo->rollBack();
                $_SESSION['message'] = "Stok " . htmlspecialchars($item['name']) . " tidak mencukupi. Mohon sesuaikan jumlah di keranjang.";
                $_SESSION['message_type'] = "danger";
                header('Location: cart.php');
                exit();
            }

            $stmt_item->execute([$order_id, $item['id'], $item['quantity'], $item['price'], $item['notes']]);
            $stmt_stock->execute([$item['quantity'], $item['id'], $item['quantity']]); // Ensure stock doesn't go negative
        }

        $pdo->commit();

        // Clear cart
        unset($_SESSION['cart']);

        $_SESSION['message'] = "Pesanan Anda berhasil dibuat! Nomor Pesanan: #" . $order_id;
        $_SESSION['message_type'] = "success";
        header('Location: my_orders.php');
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['message'] = "Terjadi kesalahan saat memproses pesanan: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
        error_log("Checkout error: " . $e->getMessage());
        header('Location: checkout.php');
        exit();
    }
}
?>

<main class="container my-5">
    <h2 class="mb-4">Checkout Pesanan</h2>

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

    <div class="row">
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header">
                    Ringkasan Pesanan
                </div>
                <div class="card-body">
                    <ul class="list-group mb-3">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <li class="list-group-item d-flex justify-content-between lh-sm">
                                <div>
                                    <h6 class="my-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted">Jumlah: <?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 2, ',', '.'); ?></small>
                                    <?php if (!empty($item['notes'])): ?>
                                        <br><small class="text-muted">Catatan: <?php echo htmlspecialchars($item['notes']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <span class="text-muted">Rp <?php echo number_format($item['price'] * $item['quantity'], 2, ',', '.'); ?></span>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Total (IDR)</span>
                            <strong>Rp <?php echo number_format($total_price, 2, ',', '.'); ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    Detail Pengiriman & Pembayaran
                </div>
                <div class="card-body">
                    <form action="checkout.php" method="post">
                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="whatsapp_number" class="form-label">Nomor WhatsApp</label>
                            <input type="tel" class="form-control" id="whatsapp_number" name="whatsapp_number" value="<?php echo htmlspecialchars($user_data['whatsapp_number']); ?>" placeholder="Contoh: 628123456789" required>
                        </div>
                        <div class="mb-3">
                            <label for="shipping_address" class="form-label">Alamat Pengiriman Lengkap</label>
                            <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" readonly><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Metode Pemesanan</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="order_method" id="order_method_delivery" value="DiAntar" checked>
                                    <label class="form-check-label" for="order_method_delivery">DiAntar</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="order_method" id="order_method_pickup" value="Diambil">
                                    <label class="form-check-label" for="order_method_pickup">Diambil</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Metode Pembayaran</label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="">Pilih...</option>
                                <option value="COD">Cash On Delivery (COD)</option>
                                <option value="E-Wallet">E-Wallet (OVO, GoPay, Dana)</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Pesan Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
include 'includes/footer.php';
?>
