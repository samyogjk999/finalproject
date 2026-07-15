<?php
// functions.php
require_once __DIR__ . '/config.php';

function start_secure_session() {
    if (session_status() == PHP_SESSION_NONE) {
        ini_set('session.use_only_cookies', 1);
        $cookieParams = session_get_cookie_params();
        session_set_cookie_params(
            $cookieParams["lifetime"],
            $cookieParams["path"],
            $cookieParams["domain"],
            true,
            true
        );
        session_start();
        session_regenerate_id(true);
    }
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function redirect($page) {
    // All pages are in backend/ folder
    header("Location: " . $page);
    exit();
}

function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function emailExists($conn, $email) {
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

function saveUploadRecord($conn, $user_id, $filename) {
    $stmt = $conn->prepare("INSERT INTO uploads (user_id, upload_filename) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $filename);
    return $stmt->execute();
}

// Compares current stock on hand against next month's predicted demand to
// flag products that need reordering, are fine as-is, or are overstocked.
// Used by inventory_status.php, dashboard.php's alert card, and results.php.
function get_stock_status($stock_level, $predicted_demand) {
    if ($predicted_demand <= 0) {
        return ['label' => 'No Forecast', 'class' => 'status-neutral'];
    }
    $ratio = $stock_level / $predicted_demand;
    if ($ratio < 1.0) {
        return ['label' => 'Reorder Now',  'class' => 'status-critical'];
    } elseif ($ratio < 1.3) {
        return ['label' => 'Low Stock',    'class' => 'status-warning'];
    } elseif ($ratio > 3.0) {
        return ['label' => 'Overstocked',  'class' => 'status-info'];
    } else {
        return ['label' => 'Good',     'class' => 'status-good'];
    }
}
?>