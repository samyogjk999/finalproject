<?php
// history.php — Forecast History Page
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';

start_secure_session();
if (!is_logged_in()) {
    redirect('login.php');
}

$logged_in_user_id   = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

// Fetch all forecast runs for this user
$runs = [];
$sql  = "SELECT fr.run_id, fr.upload_filename, fr.model_used, fr.status, fr.created_at,
                COUNT(DISTINCT fres.product_id) as product_count,
                mm_rf.r2_score as rf_r2,
                mm_lr.r2_score as lr_r2,
                mm_rf.mae as rf_mae,
                mm_lr.mae as lr_mae
         FROM forecast_runs fr
         LEFT JOIN forecast_results fres ON fres.run_id = fr.run_id
         LEFT JOIN model_metrics mm_rf   ON mm_rf.run_id = fr.run_id AND mm_rf.model_name = 'Random Forest'
         LEFT JOIN model_metrics mm_lr   ON mm_lr.run_id = fr.run_id AND mm_lr.model_name = 'Linear Regression'
         WHERE fr.user_id = ?
         GROUP BY fr.run_id
         ORDER BY fr.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $runs[] = $row;
}
$stmt->close();

// Total stats
$total_runs     = count($runs);
$total_products = array_sum(array_column($runs, 'product_count'));
$best_r2        = $total_runs > 0 ? max(array_column($runs, 'rf_r2')) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forecast History - Inventory Demand Forecasting</title>
    <link rel="stylesheet" href="../frontend/css/styles.css?v=2">
    <style>
        .history-header {
            background: linear-gradient(135deg, #1a472a, #2d6a4f);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .history-header h1 { margin: 0 0 8px 0; font-size: 28px; }
        .history-header p  { margin: 0; opacity: 0.85; font-size: 15px; }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            border-top: 4px solid #1a472a;
        }
        .stat-card .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #1a472a;
            display: block;
        }
        .stat-card .stat-label {
            font-size: 13px;
            color: #666;
            margin-top: 6px;
            display: block;
        }

        .history-table-wrap {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }
        .history-table-wrap h2 {
            padding: 20px 24px 0;
            color: #1a472a;
            margin: 0 0 16px 0;
        }
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        .history-table th {
            background: #1a472a;
            color: white;
            padding: 12px 16px;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
        }
        .history-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 13px;
            color: #333;
        }
        .history-table tr:last-child td { border-bottom: none; }
        .history-table tr:hover td { background: #f8fffe; }
        .history-table tr:nth-child(even) td { background: #fafafa; }
        .history-table tr:nth-child(even):hover td { background: #f8fffe; }

        .badge-success {
            background: #d4edda;
            color: #155724;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-rf {
            background: #d4edda;
            color: #155724;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .r2-bar-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .r2-bar {
            height: 8px;
            border-radius: 4px;
            background: #e0e0e0;
            flex: 1;
            overflow: hidden;
        }
        .r2-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #1a472a, #52b788);
            border-radius: 4px;
        }
        .r2-val { font-weight: 700; color: #1a472a; min-width: 45px; font-size: 12px; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #888;
        }
        .empty-state h3 { font-size: 20px; margin-bottom: 10px; }
        .empty-state p  { margin-bottom: 20px; }

        .btn-sm {
            padding: 6px 14px;
            font-size: 12px;
            border-radius: 6px;
            background: #1a472a;
            color: white;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-sm:hover { background: #2d6a4f; }
        .btn-danger-sm {
            padding: 6px 14px;
            font-size: 12px;
            border-radius: 6px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-danger-sm:hover { background: #c82333; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>

<div class="main-content">

    <div class="history-header">
        <h1 class="banner-title">Forecast History</h1>
        <p>View all your past forecast sessions, model performance, and results.</p>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-card">
            <span class="stat-number"><?= $total_runs ?></span>
            <span class="stat-label">Total Forecast Runs</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= $total_products ?></span>
            <span class="stat-label">Total Products Forecasted</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= $best_r2 > 0 ? number_format($best_r2 * 100, 1) . '%' : 'N/A' ?></span>
            <span class="stat-label">Best R² Score Achieved</span>
        </div>
    </div>

    <!-- History Table -->
    <div class="history-table-wrap">
        <h2>All Forecast Sessions</h2>
        <?php if (empty($runs)): ?>
            <div class="empty-state">
                <h3>No forecast history yet</h3>
                <p>Upload your first CSV file to start forecasting.</p>
                <a href="upload_data.php" class="btn btn-primary">Upload Data Now</a>
            </div>
        <?php else: ?>
        <table class="history-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date & Time</th>
                    <th>File Uploaded</th>
                    <th>Products</th>
                    <th>LR R²</th>
                    <th>RF R²</th>
                    <th>Best Model</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($runs as $i => $run):
                    $rf_r2   = $run['rf_r2'] ?? 0;
                    $lr_r2   = $run['lr_r2'] ?? 0;
                    $best    = $rf_r2 >= $lr_r2 ? 'Random Forest' : 'Linear Regression';
                    $best_r2_val = max($rf_r2, $lr_r2);
                ?>
                <tr>
                    <td><?= $total_runs - $i ?></td>
                    <td><?= date('M d, Y — h:i A', strtotime($run['created_at'])) ?></td>
                    <td><?= htmlspecialchars($run['upload_filename']) ?></td>
                    <td><?= $run['product_count'] ?> products</td>
                    <td>
                        <div class="r2-bar-wrap">
                            <div class="r2-bar">
                                <div class="r2-bar-fill" style="width:<?= min(100, $lr_r2*100) ?>%"></div>
                            </div>
                            <span class="r2-val"><?= number_format($lr_r2, 4) ?></span>
                        </div>
                    </td>
                    <td>
                        <div class="r2-bar-wrap">
                            <div class="r2-bar">
                                <div class="r2-bar-fill" style="width:<?= min(100, $rf_r2*100) ?>%"></div>
                            </div>
                            <span class="r2-val"><?= number_format($rf_r2, 4) ?></span>
                        </div>
                    </td>
                    <td><span class="badge-rf">🏆 <?= $best ?></span></td>
                    <td><span class="badge-success"><?= ucfirst($run['status']) ?></span></td>
                    <td><a href="results.php" class="btn-sm">View Results</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="card-grid">
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">New Forecast</h3>
                <p class="card-text">Upload new sales data to generate a fresh demand forecast.</p>
                <a href="upload_data.php" class="btn btn-primary">Upload CSV</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">Latest Results</h3>
                <p class="card-text">View the most recent forecast results and model comparison.</p>
                <a href="results.php" class="btn btn-primary">View Results</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">My Profile</h3>
                <p class="card-text">View your account details and forecast statistics.</p>
                <a href="profile.php" class="btn btn-primary">View Profile</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>