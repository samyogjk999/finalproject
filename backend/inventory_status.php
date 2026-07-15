<?php
require_once __DIR__ . '/functions.php';
start_secure_session();
if (!is_logged_in()) { redirect('login.php'); }

$logged_in_user_id = $_SESSION['user_id'];

// Pull products from the user's most recent forecast run (highest run_id),
// using Random Forest predictions (generally the stronger model per Table 4.1).
$stmt = $conn->prepare("
    SELECT fr2.product_id, fr2.product_name, fr2.category, fr2.stock_level,
           fr2.predicted_demand, fr2.price
    FROM forecast_results fr2
    JOIN forecast_runs r ON r.run_id = fr2.run_id
    WHERE r.user_id = ? AND r.run_id = (
        SELECT MAX(run_id) FROM forecast_runs WHERE user_id = ?
    )
    AND fr2.model_used = 'Random Forest'
    ORDER BY fr2.stock_level / GREATEST(fr2.predicted_demand, 1) ASC
");
$stmt->bind_param("ii", $logged_in_user_id, $logged_in_user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$reorder_count = 0;
foreach ($rows as $r) {
    $status = get_stock_status($r['stock_level'], $r['predicted_demand']);
    if ($status['class'] === 'status-critical') $reorder_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inventory Status - Inventory Demand Forecasting</title>
<link rel="stylesheet" href="../frontend/css/styles.css?v=2">
<style>
.status-badge{display:inline-block;padding:4px 10px;border-radius:12px;font-size:0.85rem;font-weight:600;}
.status-critical{background:#fde2e2;color:#b42318;}
.status-warning{background:#fff2cc;color:#946200;}
.status-good{background:#d8f3dc;color:#1b5e20;}
.status-info{background:#e0e7ff;color:#3730a3;}
.status-neutral{background:#eee;color:#555;}
.inv-summary{display:flex;gap:16px;margin:20px 0;}
.inv-card{flex:1;background:#fff;border:1px solid #e0e0e0;border-radius:10px;padding:18px;text-align:center;}
.inv-card .num{font-size:1.8rem;font-weight:700;color:#1b4332;}
table.inv-table{width:100%;border-collapse:collapse;background:#fff;}
table.inv-table th, table.inv-table td{padding:10px 12px;border-bottom:1px solid #eee;text-align:left;}
table.inv-table th{background:#1b4332;color:#fff;}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div style="padding:20px;max-width:1100px;margin:0 auto;">
    <div style="background:linear-gradient(135deg,#1b4332,#2d6a4f);color:#fff;padding:24px;border-radius:12px;">
        <h1 class="banner-title" style="margin:0;">Inventory Status</h1>
        <p style="margin:6px 0 0;">Current stock levels compared against next month's predicted demand.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div style="text-align:center;padding:60px 0;">
            <h3>No inventory data yet</h3>
            <p>Upload sales data and run a forecast first — inventory status is calculated from your most recent forecast run.</p>
            <a href="upload_data.php" style="background:#1b4332;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;">Upload Data Now</a>
        </div>
    <?php else: ?>
        <div class="inv-summary">
            <div class="inv-card"><div class="num"><?= count($rows) ?></div>Products Tracked</div>
            <div class="inv-card"><div class="num" style="color:#b42318;"><?= $reorder_count ?></div>Need Reorder</div>
            <div class="inv-card"><div class="num"><?= count($rows) - $reorder_count ?></div>Stock OK</div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th>Product</th><th>Category</th><th>Current Stock</th>
                    <th>Predicted Demand (Next Month)</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $status = get_stock_status($r['stock_level'], $r['predicted_demand']); ?>
                <tr>
                    <td><?= htmlspecialchars($r['product_name']) ?></td>
                    <td><?= htmlspecialchars($r['category']) ?></td>
                    <td><?= (int)$r['stock_level'] ?> units</td>
                    <td><?= (int)$r['predicted_demand'] ?> units</td>
                    <td><span class="status-badge <?= $status['class'] ?>"><?= $status['label'] ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>