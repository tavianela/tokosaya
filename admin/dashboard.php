<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

include '../config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LUMPIEZ</title>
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
                <h2>Selamat Datang, Admin <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            Manajemen Produk
                        </div>
                        <div class="card-body">
                            <p class="card-text">Kelola daftar produk, harga, stok, dan gambar.</p>
                            <a href="products.php" class="btn btn-primary">Go to Products</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            Manajemen Pesanan
                        </div>
                        <div class="card-body">
                            <p class="card-text">Lihat dan kelola pesanan pelanggan, perbarui status pesanan.</p>
                            <a href="manage_orders.php" class="btn btn-primary">Go to Orders</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
