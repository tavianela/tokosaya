<?php
include 'config/database.php'; // Include database connection
include 'includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="hero-section d-flex align-items-center justify-content-center text-center">
        <div class="container">
            <h1 class="display-4">LUMPIEZ<br>Lumpia Pisang Maniez 🍌🍫</h1>
            <p class="lead">Nikmati kelezatan lumpia pisang dengan berbagai varian rasa yang menggugah selera!</p>
            <a href="menu.php" class="btn btn-primary btn-lg mt-3">Pesan Sekarang</a>
        </div>
        </section>
    
        <!-- Promotion Carousel -->
        <section class="container my-5">
            
            <div id="promoCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <img src="images/promo1.jpg" class="d-block w-100 rounded" alt="Promo 1">
                        <div class="carousel-caption d-none d-md-block">
                            <h5>Diskon 10% untuk Pembelian Pertama!</h5>
                            <p>Gunakan kode promo: LUMPIEZBARU</p>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="images/promo2.jpg" class="d-block w-100 rounded" alt="Promo 2">
                        <div class="carousel-caption d-none d-md-block">
                            <h5>Paket Hemat Keluarga</h5>
                            <p>Beli 3 gratis 1 untuk varian apa saja!</p>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="images/promo3.jpg" class="d-block w-100 rounded" alt="Promo 3">
                        <div class="carousel-caption d-none d-md-block">
                            <h5>Varian Baru: Lumpia Pisang Durian!</h5>
                            <p>Rasakan sensasi unik perpaduan pisang dan durian.</p>
                        </div>
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#promoCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#promoCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </section>
    
        <!-- Product Showcase Section -->
    <section class="container my-5">
        <h2 class="text-center mb-4">Produk Kami</h2>
        <div class="row">
            <?php
            try {
                $stmt = $pdo->query("SELECT id, name, description, image FROM products ORDER BY name ASC");
                $products = $stmt->fetchAll();

                if (count($products) > 0) {
                    foreach ($products as $product) {
                        $image_src = 'imglumpiez/' . htmlspecialchars($product['image']);
                        echo '
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <img src="' . $image_src . '" class="card-img-top" alt="' . htmlspecialchars($product['name']) . '">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">' . htmlspecialchars($product['name']) . '</h5>
                                    <button class="btn btn-outline-primary btn-sm toggle-description" data-product-id="' . $product['id'] . '">Baca Disini</button>
                                    <div id="description-' . $product['id'] . '" class="product-description mt-2" style="display: none;">
                                        <h6>Bahan-bahan:</h6>
                                        <p>' . nl2br(htmlspecialchars($product['description'])) . '</p>
                                    </div>
                                </div>
                            </div>
                        </div>';
                    }
                } else {
                    echo '<p class="text-center">Belum ada produk yang tersedia saat ini.</p>';
                }
            } catch (PDOException $e) {
                echo '<p class="text-center text-danger">Error fetching products: ' . $e->getMessage() . '</p>';
            }
            ?>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="container my-5">


        <div class="row" id="testimonials-container">
            <?php
            // Fetch testimonials from database
            try {
                $stmt = $pdo->query("SELECT customer_name, rating, comment, image FROM testimonials ORDER BY created_at DESC LIMIT 3");
                $testimonials = $stmt->fetchAll();

                if (count($testimonials) > 0) {
                    foreach ($testimonials as $testimonial) {
                        $stars = str_repeat('⭐', $testimonial['rating']);
                        $image_src = !empty($testimonial['image']) ? 'images/' . htmlspecialchars($testimonial['image']) : 'https://via.placeholder.com/100';
                        echo '
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 text-center p-3">
                                <img src="' . $image_src . '" class="rounded-circle mx-auto mb-3" alt="' . htmlspecialchars($testimonial['customer_name']) . '" style="width: 100px; height: 100px; object-fit: cover;">
                                <h5 class="card-title">' . htmlspecialchars($testimonial['customer_name']) . '</h5>
                                <p class="text-warning">' . $stars . '</p>
                                <p class="card-text">"' . htmlspecialchars($testimonial['comment']) . '"</p>
                            </div>
                        </div>';
                    }
                } else {

                }
            } catch (PDOException $e) {
                echo '<p class="text-center text-danger">Error fetching testimonials: ' . $e->getMessage() . '</p>';
            }
            ?>
        </div>
    </section>
</main>



<?php
include 'includes/footer.php';
?>
