<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'config/database.php';
include 'includes/header.php';

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = '';

// Default values from DB, or from POST if validation fails
$user_data = [];

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if (!$user_data) {
        // User not found, something is wrong
        session_unset();
        session_destroy();
        $_SESSION['message'] = "Data pengguna tidak ditemukan. Silakan login kembali.";
        $_SESSION['message_type'] = "danger";
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    error_log("Error fetching user data in edit_profile: " . $e->getMessage());
    die("ERROR: Could not retrieve user data. Please try again later.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $whatsapp_number = $_POST['whatsapp_number'];

    // Update user_data with submitted values so they persist in the form
    $user_data['full_name'] = $full_name;
    $user_data['email'] = $email;
    $user_data['address'] = $address;
    $user_data['whatsapp_number'] = $whatsapp_number;

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }
    if (empty($address)) {
        $errors[] = 'Address is required.';
    }
    if (empty($whatsapp_number)) {
        $errors[] = 'WhatsApp number is required.';
    }

    // Check if email already exists for another user
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered by another user.';
        }
    } catch (PDOException $e) {
        error_log("Database error during email check in edit_profile: " . $e->getMessage());
        $errors[] = 'A database error occurred during email verification.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, address = ?, whatsapp_number = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $address, $whatsapp_number, $user_id]);
            
            // Update session name if changed
            $_SESSION['user_name'] = $full_name;
            
            $_SESSION['message'] = 'Profile updated successfully!';
            $_SESSION['message_type'] = 'success';
            header('Location: profile.php'); // Redirect to profile page after successful update
            exit();

        } catch (PDOException $e) {
            error_log("Database error during profile update: " . $e->getMessage());
            $_SESSION['message'] = 'A database error occurred during profile update. Please try again later.';
            $_SESSION['message_type'] = 'danger';
            header('Location: edit_profile.php'); // Redirect back to edit page with error
            exit();
        }
    } else {
        // Store errors and user_data in session to re-populate form after redirect
        $_SESSION['errors'] = $errors;
        $_SESSION['message_type'] = 'danger';
        $_SESSION['temp_user_data'] = $user_data; // Store submitted data for re-population
        header('Location: edit_profile.php'); // Redirect back to edit page with errors
        exit();
    }
}

// Check for messages/errors/temp_user_data from session after redirect
if (isset($_SESSION['message'])) {
    $success_message = $_SESSION['message']; // This is not actually success_message but a generic message
    unset($_SESSION['message']);
}
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']);
}
if (isset($_SESSION['temp_user_data'])) {
    $user_data = $_SESSION['temp_user_data']; // Use submitted data for form
    unset($_SESSION['temp_user_data']);
}
// At this point, $user_data contains either DB data or submitted (failed) data

?>

<main class="container my-5">
    <div class="row justify="text-center" text-danger"><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <form action="edit_profile.php" method="post">
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="whatsapp_number" class="form-label">WhatsApp Number</label>
                            <input type="text" name="whatsapp_number" id="whatsapp_number" class="form-control" value="<?php echo htmlspecialchars($user_data['whatsapp_number']); ?>" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center">
                    <a href="profile.php">Kembali ke Profil</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
include 'includes/footer.php';
?>
