<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$error = '';
$form_title = '';
$form_description = '';
$form_link = '';
$form_is_active = true;

// Handle Add/Edit Promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_promotion']) || isset($_POST['edit_promotion'])) {
        $title = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $link = trim($_POST['link'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // Store submitted values to repopulate form on error
        $form_title = $title;
        $form_description = $description;
        $form_link = $link;
        $form_is_active = $is_active;

        // Basic validation
        if (empty($title)) {
            $error = 'Title is required.';
        } elseif (!empty($link) && !filter_var($link, FILTER_VALIDATE_URL)) {
            $error = 'Invalid URL format for Link.';
        }

        $image_path = '';
        $current_image_path = '';

        if (isset($_POST['edit_promotion'])) {
            $promo_id = $_POST['promo_id'];
            $current_image_path = $_POST['current_image_path'];
            // If no new image uploaded, keep the current one
            if ($_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
                $image_path = $current_image_path;
            }
        }
        
        // Handle image upload if no error so far
        if (empty($error) && isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = '../images/promotions/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $image_name = uniqid('promo_') . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION); // Sanitize filename
            $image_path = $target_dir . $image_name;
            
            // Basic file type validation
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            if (!in_array($_FILES['image']['type'], $allowed_types)) {
                $error = 'Invalid image type. Only JPG, PNG, GIF are allowed.';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) { // Max 5MB
                $error = 'Image size exceeds 5MB.';
            } elseif (!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                $error = 'Failed to upload image.';
            } else {
                $image_path = 'images/promotions/' . $image_name; // Path to store in DB
                // Delete old image if a new one is uploaded during edit
                if (!empty($current_image_path) && file_exists('../' . $current_image_path) && $current_image_path !== $image_path) {
                    unlink('../' . $current_image_path);
                }
            }
        } elseif (empty($error) && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
             // Handle other upload errors
            $error = 'Image upload error: ' . $_FILES['image']['error'];
        }

        if (empty($error)) {
            if (isset($_POST['add_promotion'])) {
                $stmt = $pdo->prepare("INSERT INTO promotions (image_path, title, description, link, is_active) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$image_path, $title, $description, $link, $is_active])) {
                    $message = 'Promotion added successfully.';
                    // Clear form after successful addition
                    $form_title = $form_description = $form_link = '';
                    $form_is_active = true;
                } else {
                    $error = 'Failed to add promotion.';
                }
            } elseif (isset($_POST['edit_promotion'])) {
                $stmt = $pdo->prepare("UPDATE promotions SET image_path = ?, title = ?, description = ?, link = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$image_path, $title, $description, $link, $is_active, $promo_id])) {
                    $message = 'Promotion updated successfully.';
                } else {
                    $error = 'Failed to update promotion.';
                }
            }
        }
    } elseif (isset($_POST['delete_promotion'])) {
        $promo_id = (int)$_POST['promo_id'];
        $image_to_delete = $_POST['image_to_delete'];

        try {
            $stmt = $pdo->prepare("DELETE FROM promotions WHERE id = ?");
            if ($stmt->execute([$promo_id])) {
                if (!empty($image_to_delete) && file_exists('../' . $image_to_delete)) {
                    unlink('../' . $image_to_delete);
                }
                $message = 'Promotion deleted successfully.';
            } else {
                $error = 'Failed to delete promotion.';
            }
        } catch (PDOException $e) {
            error_log("Database error deleting promotion: " . $e->getMessage());
            $error = 'A database error occurred during deletion.';
        }
    }
}

// Fetch all promotions
try {
    $promotions = $pdo->query("SELECT * FROM promotions ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    error_log("Database error fetching promotions: " . $e->getMessage());
    $error = 'A database error occurred while fetching promotions.';
    $promotions = [];
}


// Fetch promotion for editing if ID is provided in GET
$edit_promotion = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM promotions WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_promotion = $stmt->fetch();
        if ($edit_promotion) {
            // Pre-fill form with existing data for editing
            $form_title = $edit_promotion['title'];
            $form_description = $edit_promotion['description'];
            $form_link = $edit_promotion['link'];
            $form_is_active = $edit_promotion['is_active'];
        }
    } catch (PDOException $e) {
        error_log("Database error fetching promotion for edit: " . $e->getMessage());
        $error = 'A database error occurred while fetching promotion details for editing.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Promotions - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Page Content -->
        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <button class="btn btn-primary" id="sidebarToggle"><i class="bi bi-list"></i></button>
                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                            <li class="nav-item">
                                <a class="nav-link" href="logout.php">Logout</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <div class="container-fluid">
                <h1 class="mt-4">Manage Promotions</h1>
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <?php echo $edit_promotion ? 'Edit Promotion' : 'Add New Promotion'; ?>
                    </div>
                    <div class="card-body">
                        <form action="manage_promotions.php" method="POST" enctype="multipart/form-data">
                            <?php if ($edit_promotion): ?>
                                <input type="hidden" name="promo_id" value="<?php echo htmlspecialchars($edit_promotion['id']); ?>">
                                <input type="hidden" name="current_image_path" value="<?php echo htmlspecialchars($edit_promotion['image_path']); ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label for="image" class="form-label">Image</label>
                                <input type="file" class="form-control" id="image" name="image" <?php echo $edit_promotion && empty($edit_promotion['image_path']) ? 'required' : ''; ?>>
                                <?php if ($edit_promotion && $edit_promotion['image_path']): ?>
                                    <small class="form-text text-muted">Current image: <a href="../<?php echo htmlspecialchars($edit_promotion['image_path']); ?>" target="_blank"><?php echo basename(htmlspecialchars($edit_promotion['image_path'])); ?></a></small>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($form_title); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($form_description); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="link" class="form-label">Link</label>
                                <input type="url" class="form-control" id="link" name="link" value="<?php echo htmlspecialchars($form_link); ?>">
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" <?php echo $form_is_active ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                            <button type="submit" name="<?php echo $edit_promotion ? 'edit_promotion' : 'add_promotion'; ?>" class="btn btn-primary">
                                <?php echo $edit_promotion ? 'Update Promotion' : 'Add Promotion'; ?>
                            </button>
                            <?php if ($edit_promotion): ?>
                                <a href="manage_promotions.php" class="btn btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        Existing Promotions
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th>Link</th>
                                        <th>Active</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($promotions)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No promotions found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($promotions as $promo): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($promo['id']); ?></td>
                                                <td>
                                                    <?php if ($promo['image_path']): ?>
                                                        <img src="../<?php echo htmlspecialchars($promo['image_path']); ?>" alt="Promo Image" style="width: 100px;">
                                                    <?php else: ?>
                                                        No Image
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($promo['title']); ?></td>
                                                <td><?php echo nl2br(htmlspecialchars($promo['description'])); ?></td>
                                                <td>
                                                    <?php if (!empty($promo['link'])): ?>
                                                        <a href="<?php echo htmlspecialchars($promo['link']); ?>" target="_blank"><?php echo htmlspecialchars($promo['link']); ?></a>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $promo['is_active'] ? 'Yes' : 'No'; ?></td>
                                                <td>
                                                    <a href="manage_promotions.php?edit_id=<?php echo htmlspecialchars($promo['id']); ?>" class="btn btn-sm btn-warning">Edit</a>
                                                    <form action="manage_promotions.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this promotion?');">
                                                        <input type="hidden" name="promo_id" value="<?php echo htmlspecialchars($promo['id']); ?>">
                                                        <input type="hidden" name="image_to_delete" value="<?php echo htmlspecialchars($promo['image_path']); ?>">
                                                        <button type="submit" name="delete_promotion" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        var el = document.getElementById("wrapper");
        var toggleButton = document.getElementById("sidebarToggle");

        toggleButton.onclick = function () {
            el.classList.toggle("toggled");
        };
    </script>
</body>
</html>
