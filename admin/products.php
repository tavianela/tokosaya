<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

include '../config/database.php';

// Handle Add/Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_product']) || isset($_POST['edit_product']))) {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $name = htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($_POST['description'], ENT_QUOTES, 'UTF-8');
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'], FILTER_VALIDATE_INT);
    $image_name = '';

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "../imglumpiez/";
        $image_name = basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if ($check !== false) {
            // Allow certain file formats
            if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
                $_SESSION['message'] = "Maaf, hanya file JPG, JPEG, PNG & GIF yang diizinkan.";
                $_SESSION['message_type'] = "danger";
            } else {
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    // Image uploaded successfully
                } else {
                    $_SESSION['message'] = "Maaf, terjadi kesalahan saat mengunggah gambar Anda.";
                    $_SESSION['message_type'] = "danger";
                }
            }
        } else {
            $_SESSION['message'] = "File bukan gambar.";
            $_SESSION['message_type'] = "danger";
        }
    } else if (isset($_POST['existing_image'])) {
        $image_name = htmlspecialchars($_POST['existing_image'], ENT_QUOTES, 'UTF-8');
    }

    if (isset($_POST['add_product'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, stock) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $image_name, $stock]);
            $_SESSION['message'] = "Produk berhasil ditambahkan!";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Gagal menambahkan produk: " . $e->getMessage();
            $_SESSION['message_type'] = "danger";
            error_log("Add product error: " . $e->getMessage());
        }
    } elseif (isset($_POST['edit_product'])) {
        try {
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?";
            $params = [$name, $description, $price, $stock];
            if (!empty($image_name)) {
                $sql .= ", image = ?";
                $params[] = $image_name;
            }
            $sql .= " WHERE id = ?";
            $params[] = $product_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['message'] = "Produk berhasil diperbarui!";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Gagal memperbarui produk: " . $e->getMessage();
            $_SESSION['message_type'] = "danger";
            error_log("Edit product error: " . $e->getMessage());
        }
    }
    header('Location: products.php');
    exit();
}

// Handle Delete Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = (int)$_POST['product_id'];
    try {
        // Optionally delete image file
        $stmt_img = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt_img->execute([$product_id]);
        $product_img = $stmt_img->fetchColumn();
        if ($product_img && file_exists("../imglumpiez/" . $product_img)) {
            unlink("../imglumpiez/" . $product_img);
        }

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $_SESSION['message'] = "Produk berhasil dihapus!";
        $_SESSION['message_type'] = "success";
    } catch (PDOException $e) {
        $_SESSION['message'] = "Gagal menghapus produk: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
        error_log("Delete product error: " . $e->getMessage());
    }
    header('Location: products.php');
    exit();
}

// Fetch all products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name ASC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching products for admin products page: " . $e->getMessage());
    $products = [];
}

// For editing: pre-fill form if product_id is provided in GET
$edit_product = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_product = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error fetching product for edit: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - LUMPIEZ Admin</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <?php include 'includes/sidebar.php'; ?>
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manajemen Produk</h2>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>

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

            <div class="card mb-4">
                <div class="card-header">
                    <?php echo $edit_product ? 'Edit Produk' : 'Tambah Produk Baru'; ?>
                </div>
                <div class="card-body">
                    <form action="products.php" method="post" enctype="multipart/form-data">
                        <?php if ($edit_product): ?>
                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($edit_product['id']); ?>">
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_product['image']); ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Produk</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($edit_product['name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($edit_product['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="price" class="form-label">Harga</label>
                            <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($edit_product['price'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="stock" class="form-label">Stok</label>
                            <input type="number" class="form-control" id="stock" name="stock" value="<?php echo htmlspecialchars($edit_product['stock'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label">Gambar Produk</label>
                            <input type="file" class="form-control" id="image" name="image">
                            <?php if ($edit_product && !empty($edit_product['image'])): ?>
                                <small class="form-text text-muted">Gambar saat ini: <?php echo htmlspecialchars($edit_product['image']); ?></small><br>
                                <img src="../imglumpiez/<?php echo htmlspecialchars($edit_product['image']); ?>" alt="Current Image" style="width: 100px; height: 100px; object-fit: cover; margin-top: 10px;">
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="<?php echo $edit_product ? 'edit_product' : 'add_product'; ?>" class="btn btn-primary">
                            <?php echo $edit_product ? 'Update Produk' : 'Tambah Produk'; ?>
                        </button>
                        <?php if ($edit_product): ?>
                            <a href="products.php" class="btn btn-secondary">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <h3>Daftar Produk</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gambar</th>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['id']); ?></td>
                                    <td>
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="../imglumpiez/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php else: ?>
                                            Tidak ada gambar
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>Rp <?php echo number_format($product['price'], 2, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($product['stock']); ?></td>
                                    <td>
                                        <a href="products.php?edit_id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <form action="products.php" method="post" class="d-inline" onsubmit="return confirm('Anda yakin ingin menghapus produk ini?');">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" name="delete_product" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada produk ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
