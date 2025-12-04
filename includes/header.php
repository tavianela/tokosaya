<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fetch notification count for logged-in user
$notification_count = 0;
if (isset($_SESSION['user_id'])) {
    // Ensure database connection is available
    if (!isset($pdo)) {
        // This path might be relative to the file including it.
        // A more robust solution would be a single entry point (like index.php) that defines a base path.
        $db_path = __DIR__ . '/../config/database.php';
        if (file_exists($db_path)) {
            include_once $db_path;
        }
    }

    if (isset($pdo)) {
        try {
            $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt_count->execute([$_SESSION['user_id']]);
            $notification_count = $stmt_count->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error fetching notification count: " . $e->getMessage());
            // Keep $notification_count = 0
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUMPIEZ — Lumpia Pisang Maniez 🍌🍫</title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍌</text></svg>">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">LUMPIEZ 🍌🍫</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="menu.php">Menu Produk</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">Keranjang</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Hubungi Kami</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_orders.php">Riwayat Pesanan</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownUser" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Halo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                                <?php if ($notification_count > 0): ?>
                                    <span class="badge bg-danger"><?php echo $notification_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="navbarDropdownUser">
                                <li><a class="dropdown-item" href="profile.php">
                                    Profil Saya 
                                    <?php if ($notification_count > 0): ?>
                                        <span class="badge bg-danger"><?php echo $notification_count; ?></span>
                                    <?php endif; ?>
                                </a></li>
                                <li><a class="dropdown-item" href="my_orders.php">Riwayat Pesanan</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php elseif (isset($_SESSION['admin_id'])): ?>
                        <li class="nav-item">
                            <span class="nav-link">Halo Admin, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/products.php">Manajemen Produk</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/manage_orders.php">Manajemen Pesanan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/logout.php">Logout Admin</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="auth.php">Login/Daftar Pembeli</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="container mt-4">
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
            <?php
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
        <?php endif; ?>
