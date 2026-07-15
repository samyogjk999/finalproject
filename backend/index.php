<?php
// index.php - Landing page for Inventory Demand Forecasting system

require_once __DIR__ . '/functions.php'; // Session and redirect helpers

// Start session securely
start_secure_session();

// Redirect to dashboard if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Demand Forecasting - Welcome</title>
    <link rel="stylesheet" href="../frontend/css/styles.css?v=2">
</head>
<body>

<div class="main-content">
    <div class="welcome-section">
        <h1>Welcome to Inventory Demand Forecasting</h1>
        <p>Predict your inventory needs using machine learning.</p>
        <p>Please log in or register to continue.</p>
        <a href="login.php" class="btn btn-primary">Login</a>
        <a href="register.php" class="btn btn-secondary">Register</a>
    </div>
</div>

</body>
</html>