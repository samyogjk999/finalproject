<?php
// config.php
// Central configuration — defines ROOT_PATH so all files know where the project lives

define('ROOT_PATH',   dirname(__DIR__) . '/');          // C:/xampp/htdocs/inventory/
define('BACKEND_PATH', ROOT_PATH . 'backend/');
define('FRONTEND_PATH', ROOT_PATH . 'frontend/');
define('ML_PATH',      ROOT_PATH . 'ml/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventory_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    error_log("Database Connection Failed: " . $conn->connect_error);
    die("Connection failed. Please check the system configuration.");
}
$conn->set_charset("utf8");
?>
