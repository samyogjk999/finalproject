<?php
// dashboard.php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';

start_secure_session();
if (!is_logged_in()) {
    redirect('login.php');
}

$logged_in_user_id   = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

// Real stats from DB
$total_uploads = 0;
$total_forecasts = 0;
$total_products = 0;
$best_r2 = 0;

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM uploads WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$total_uploads = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM forecast_runs WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$total_forecasts = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(DISTINCT product_id) as c FROM forecasts WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$total_products = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare("SELECT MAX(r2_score) as r FROM model_metrics mm JOIN forecast_runs fr ON fr.run_id=mm.run_id WHERE fr.user_id=?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$best_r2 = $stmt->get_result()->fetch_assoc()['r'] ?? 0;
$stmt->close();

// Reorder alert count — products where stock is below predicted next-month demand,
// based on the user's most recent forecast run.
$reorder_alert_count = 0;
$stmt = $conn->prepare("
    SELECT stock_level, predicted_demand FROM forecast_results fr2
    JOIN forecast_runs r ON r.run_id = fr2.run_id
    WHERE r.user_id = ? AND r.run_id = (SELECT MAX(run_id) FROM forecast_runs WHERE user_id = ?)
      AND fr2.model_used = 'Random Forest'
");
$stmt->bind_param("ii", $logged_in_user_id, $logged_in_user_id);
$stmt->execute();
$inv_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
foreach ($inv_rows as $row) {
    if ($row['predicted_demand'] > 0 && $row['stock_level'] < $row['predicted_demand']) {
        $reorder_alert_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory Demand Forecasting</title>
    <link rel="stylesheet" href="../frontend/css/styles.css?v=2">
    <style>
        .dash-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .dash-stat {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            border-top: 4px solid #1a472a;
        }
        .dash-stat .num {
            font-size: 32px;
            font-weight: 700;
            color: #1a472a;
            display: block;
        }
        .dash-stat .lbl {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
            display: block;
        }
        .welcome-section {
            background: linear-gradient(135deg, #1a472a, #2d6a4f);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 24px;
        }
        .welcome-section h1 { margin: 0 0 8px 0; font-size: 26px; }
        .welcome-section p  { margin: 0; opacity: 0.9; font-size: 14px; line-height: 1.6; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>

<div class="main-content">

    <div class="welcome-section">
        <h1 class="banner-title">Welcome back, <?= htmlspecialchars($logged_in_user_name) ?>!</h1>
        <p>The Inventory Demand Forecasting system uses machine learning to predict future product demand from historical sales data. Upload your sales CSV and get instant demand forecasts using Linear Regression and Random Forest models trained on your inventory's 2,310-record historical sales dataset across 105 products and 7 categories.</p>
    </div>

    <!-- Real Stats -->
    <div class="dash-stats">
        <div class="dash-stat">
            <span class="num"><?= $total_uploads ?></span>
            <span class="lbl">Total Uploads</span>
        </div>
        <div class="dash-stat">
            <span class="num"><?= $total_forecasts ?></span>
            <span class="lbl">Forecast Runs</span>
        </div>
        <div class="dash-stat">
            <span class="num"><?= $total_products ?></span>
            <span class="lbl">Products Forecasted</span>
        </div>
        <div class="dash-stat">
            <span class="num"><?= $best_r2 > 0 ? number_format($best_r2*100,1).'%' : 'N/A' ?></span>
            <span class="lbl">Best R² Score</span>
        </div>
    </div>

    <?php if (!empty($inv_rows)): ?>
    <a href="inventory_status.php" style="text-decoration:none;">
        <div style="margin:16px 0;padding:16px 20px;border-radius:10px;display:flex;align-items:center;gap:14px;
                    background:<?= $reorder_alert_count > 0 ? '#fde2e2' : '#d8f3dc' ?>;
                    color:<?= $reorder_alert_count > 0 ? '#b42318' : '#1b5e20' ?>;">
            <span style="font-size:1.6rem;"><?= $reorder_alert_count > 0 ? '⚠️' : '✅' ?></span>
            <div>
                <strong><?= $reorder_alert_count ?> product<?= $reorder_alert_count == 1 ? '' : 's' ?> need<?= $reorder_alert_count == 1 ? 's' : '' ?> reordering</strong>
                <div style="font-size:0.9rem;">Based on your latest forecast run — click to view full Inventory Status</div>
            </div>
        </div>
    </a>
    <?php endif; ?>

    <!-- Feature Cards -->
    <div class="card-grid">
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">📤 Upload Sales Data</h3>
                <p class="card-text">Upload your most recent monthly sales data in CSV format to generate demand forecasts.</p>
                <a href="upload_data.php" class="btn btn-primary">Upload CSV</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">📊 View Forecasts</h3>
                <p class="card-text">See predicted demand for your products for the upcoming month with model comparison.</p>
                <a href="results.php" class="btn btn-primary">View Results</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">🕓 Forecast History</h3>
                <p class="card-text">View all your past forecast sessions, model performance metrics, and results.</p>
                <a href="history.php" class="btn btn-primary">View History</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">👤 My Profile</h3>
                <p class="card-text">View your account details, forecast statistics, and change your password.</p>
                <a href="profile.php" class="btn btn-primary">View Profile</a>
            </div>
        </div>
    </div>

    <div class="footer-note">
        <p>This system uses machine learning trained on your historical sales data to predict inventory demand. Ensure your uploaded CSV contains accurate historical sales data for best results.</p>
    </div>
</div>
</body>
</html>