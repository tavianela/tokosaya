<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    // Admin is logged in, redirect to products page (or dashboard)
    header('Location: dashboard.php');
    exit();
} else {
    // Admin is not logged in, redirect to admin login page
    header('Location: admin_login.php');
    exit();
}
?>