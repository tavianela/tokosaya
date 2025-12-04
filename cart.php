<?php
session_start();
include 'config/database.php';
include 'includes/header.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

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

// Handle adding to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    $quantity = max(1, (int)$_POST['quantity']); // Ensure quantity is at least 1
    $notes = htmlspecialchars($_POST['notes'], ENT_QUOTES, 'UTF-8');

    $product = getProductDetails($pdo, $product_id);

    if ($product) {
        if ($quantity > $product['stock']) {
            $_SESSION['message'] = "Stok " . htmlspecialchars($product['name']) . " tidak mencukupi. Tersedia: " . $product['stock'];
            $_SESSION['message_type'] = "danger";
        } else {
            if (isset($_SESSION['cart'][$product_id])) {
                // Update quantity if product already in cart
                $_SESSION['cart'][$product_id]['quantity'] += $quantity;
                $_SESSION['cart'][$product_id]['notes'] = $notes; // Update notes
            } else {
                // Add new product to cart
                $_SESSION['cart'][$product_id] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'],
                    'quantity' => $quantity,
                    'notes' => $notes
                ];
            }
            $_SESSION['message'] = htmlspecialchars($product['name']) . " berhasil ditambahkan ke keranjang!";
            $_SESSION['message_type'] = "success";
        }
    } else {
        $_SESSION['message'] = "Produk tidak ditemukan.";
        $_SESSION['message_type'] = "danger";
    }
    header('Location: cart.php'); // Redirect to prevent form resubmission
    exit();
}

// Handle updating cart item quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $product_id = $_POST['update_quantity'];
    $new_quantity = max(0, (int)$_POST['new_quantity']); // Quantity can be 0 to remove

    if (isset($_SESSION['cart'][$product_id])) {
        $product = getProductDetails($pdo, $product_id);
        if ($product) {
            if ($new_quantity > $product['stock']) {
                $_SESSION['message'] = "Stok " . htmlspecialchars($product['name']) . " tidak mencukupi. Tersedia: " . $product['stock'];
                $_SESSION['message_type'] = "danger";
            } elseif ($new_quantity === 0) {
                unset($_SESSION['cart'][$product_id]);
                $_SESSION['message'] = htmlspecialchars($product['name']) . " dihapus dari keranjang.";
                $_SESSION['message_type'] = "info";
            } else {
                $_SESSION['cart'][$product_id]['quantity'] = $new_quantity;
                $_SESSION['message'] = "Jumlah " . htmlspecialchars($product['name']) . " diperbarui.";
                $_SESSION['message_type'] = "success";
            }
        } else {
            $_SESSION['message'] = "Produk tidak ditemukan.";
            $_SESSION['message_type'] = "danger";
        }
    }
    header('Location: cart.php');
    exit();
}

// Handle removing item from cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $product_id = $_POST['remove_item'];
    if (isset($_SESSION['cart'][$product_id])) {
        $product_name = $_SESSION['cart'][$product_id]['name'];
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['message'] = htmlspecialchars($product_name) . " dihapus dari keranjang.";
        $_SESSION['message_type'] = "info";
    }
    header('Location: cart.php');
    exit();
}

$total_price = 0;
?>

<main class="container my-5">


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

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="alert alert-info text-center mt-5 pt-5" role="alert">
            Keranjang Anda kosong. Yuk, <a href="menu.php" class="alert-link">mulai belanja</a>!
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Catatan</th>
                        <th scope="col">Subtotal</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['cart'] as $product_id => $item):
                        $subtotal = $item['price'] * $item['quantity'];
                        $total_price += $subtotal;
                    ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item['name']); ?>
                            </td>
                            <td>Rp <?php echo number_format($item['price'], 2, ',', '.'); ?></td>
                            <td>
                                <form action="cart.php" method="post" class="d-flex align-items-center">
                                    <input type="hidden" name="update_quantity" value="<?php echo $product_id; ?>">
                                    <input type="number" name="new_quantity" value="<?php echo $item['quantity']; ?>" min="0" class="form-control form-control-sm" style="width: 70px; margin-right: 5px;">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                </form>
                            </td>
                            <td><?php echo !empty($item['notes']) ? htmlspecialchars($item['notes']) : '-'; ?></td>
                            <td>Rp <?php echo number_format($subtotal, 2, ',', '.'); ?></td>
                            <td>
                                <form action="cart.php" method="post">
                                    <input type="hidden" name="remove_item" value="<?php echo $product_id; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total Harga:</th>
                        <th colspan="2">Rp <?php echo number_format($total_price, 2, ',', '.'); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="menu.php" class="btn btn-secondary">Lanjutkan Belanja</a>
            <a href="checkout.php" class="btn btn-primary">Lanjutkan ke Checkout</a>
        </div>
    <?php endif; ?>
</main>

<?php
include 'includes/footer.php';
?>
