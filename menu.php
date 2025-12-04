<?php
include 'config/database.php';
include 'includes/header.php';

// Fetch products from database
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name ASC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    echo '<p class="text-center text-danger">Error fetching products: ' . $e->getMessage() . '</p>';
    $products = [];
}
?>

<main class="container my-5">


    <div class="row">
        <?php if (count($products) > 0): ?>
            <?php foreach ($products as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="imglumpiez/<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text flex-grow-1 mb-0"><?php echo htmlspecialchars($product['description']); ?></p>
                            <p class="price mb-0">Rp <?php echo number_format($product['price'], 2, ',', '.'); ?></p>
                            <form action="cart.php" method="post" class="mt-auto">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <div class="mb-3">
                                    <label for="quantity_<?php echo $product['id']; ?>" class="form-label">Jumlah:</label>
                                    <input type="number" name="quantity" id="quantity_<?php echo $product['id']; ?>" class="form-control" value="1" min="1" max="<?php echo $product['stock']; ?>" required>
                                    <?php if ($product['stock'] <= 5 && $product['stock'] > 0): ?>
                                        <small class="text-warning">Stok tersisa: <?php echo $product['stock']; ?></small>
                                    <?php elseif ($product['stock'] == 0): ?>
                                        <small class="text-danger">Stok habis!</small>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="notes_<?php echo $product['id']; ?>" class="form-label">Catatan Khusus (opsional):</label>
                                    <input type="text" name="notes" id="notes_<?php echo $product['id']; ?>" class="form-control" placeholder="Contoh: tambah keju ekstra">
                                </div>
                                <button type="submit" class="btn btn-primary w-100" <?php echo ($product['stock'] == 0) ? 'disabled' : ''; ?>>Tambah ke Keranjang</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center">Belum ada produk yang tersedia saat ini.</p>
        <?php endif; ?>
    </div>
</main>

<?php
include 'includes/footer.php';
?>
