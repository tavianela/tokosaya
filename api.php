<?php
require_once 'config/database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Routing
switch ($action) {
    default:
        echo json_encode(['error' => 'Invalid action.']);
        break;
}
?>