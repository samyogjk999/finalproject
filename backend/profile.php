<?php
// profile.php — User Profile Page
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';

start_secure_session();
if (!is_logged_in()) {
    redirect('login.php');
}

$logged_in_user_id   = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

// Fetch user details
$user = [];
$stmt = $conn->prepare("SELECT user_id, name, email, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();

// Fetch stats
$stats = [];
$stmt  = $conn->prepare("SELECT COUNT(*) as total_uploads FROM uploads WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$stats['uploads'] = $stmt->get_result()->fetch_assoc()['total_uploads'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total_runs FROM forecast_runs WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$stats['runs'] = $stmt->get_result()->fetch_assoc()['total_runs'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(DISTINCT product_id) as total_products FROM forecasts WHERE user_id = ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$stats['products'] = $stmt->get_result()->fetch_assoc()['total_products'];
$stmt->close();

$stmt = $conn->prepare("SELECT model_name, r2_score FROM model_metrics mm JOIN forecast_runs fr ON fr.run_id = mm.run_id WHERE fr.user_id = ? ORDER BY r2_score DESC LIMIT 1");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$best_row = $stmt->get_result()->fetch_assoc();
$stats['best_r2']    = $best_row['r2_score']   ?? 0;
$stats['best_model'] = $best_row['model_name'] ?? 'N/A';
$stmt->close();

$stmt = $conn->prepare("SELECT created_at FROM forecast_runs WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$last_run = $stmt->get_result()->fetch_assoc();
$stats['last_run'] = $last_run ? date('M d, Y', strtotime($last_run['created_at'])) : 'Never';
$stmt->close();

// Handle password change
$success_msg = '';
$error_msg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $logged_in_user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!password_verify($current, $row['password_hash'])) {
        $error_msg = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $error_msg = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $error_msg = "New passwords do not match.";
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hash, $logged_in_user_id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Password changed successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Inventory Demand Forecasting</title>
    <link rel="stylesheet" href="../frontend/css/styles.css?v=2">
    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 24px;
            margin-bottom: 30px;
        }
        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .profile-card-header {
            background: linear-gradient(135deg, #1a472a, #2d6a4f);
            color: white;
            padding: 24px;
            text-align: center;
        }
        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 12px;
            border: 3px solid rgba(255,255,255,0.4);
        }
        .profile-card-header h2 { margin: 0; font-size: 20px; }
        .profile-card-header p  { margin: 4px 0 0; opacity: 0.85; font-size: 13px; }

        .profile-info { padding: 20px; }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #666; font-weight: 500; }
        .info-value { color: #333; font-weight: 600; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            padding: 20px;
        }
        .stat-item {
            background: #f8fffe;
            border: 1px solid #e0f0e8;
            border-radius: 10px;
            padding: 16px;
            text-align: center;
        }
        .stat-item .num {
            font-size: 28px;
            font-weight: 700;
            color: #1a472a;
            display: block;
        }
        .stat-item .lbl {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
            display: block;
        }

        .pw-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 24px;
            margin-bottom: 30px;
        }
        .pw-card h3 {
            color: #1a472a;
            margin: 0 0 20px 0;
            font-size: 18px;
            border-bottom: 2px solid #e0f0e8;
            padding-bottom: 10px;
        }
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: #1a472a;
            box-shadow: 0 0 0 3px rgba(26,71,42,0.1);
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .activity-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 24px;
            margin-bottom: 30px;
        }
        .activity-card h3 {
            color: #1a472a;
            margin: 0 0 16px 0;
            font-size: 18px;
            border-bottom: 2px solid #e0f0e8;
            padding-bottom: 10px;
        }
        .activity-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f5f5f5;
            font-size: 14px;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #1a472a;
            flex-shrink: 0;
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>

<div class="main-content">

    <!-- Profile + Stats Grid -->
    <div class="profile-grid">

        <!-- Left — Profile Card -->
        <div class="profile-card">
            <div class="profile-card-header">
                <div class="avatar">👤</div>
                <h2 class="banner-title"><?= htmlspecialchars($user['name'] ?? 'User') ?></h2>
                <p>Business Owner</p>
            </div>
            <div class="profile-info">
                <div class="info-row">
                    <span class="info-label">Full Name</span>
                    <span class="info-value"><?= htmlspecialchars($user['name'] ?? '-') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?= htmlspecialchars($user['email'] ?? '-') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Member Since</span>
                    <span class="info-value"><?= isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : '-' ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Forecast</span>
                    <span class="info-value"><?= $stats['last_run'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Account Status</span>
                    <span class="info-value" style="color:#1a472a;">● Active</span>
                </div>
            </div>
        </div>

        <!-- Right — Stats -->
        <div class="profile-card">
            <div class="profile-card-header" style="text-align:left; padding: 20px 24px;">
                <h2 class="banner-title" style="font-size:18px;">My Forecast Statistics</h2>
                <p>Summary of all your forecasting activity</p>
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="num"><?= $stats['uploads'] ?></span>
                    <span class="lbl">Total Uploads</span>
                </div>
                <div class="stat-item">
                    <span class="num"><?= $stats['runs'] ?></span>
                    <span class="lbl">Forecast Runs</span>
                </div>
                <div class="stat-item">
                    <span class="num"><?= $stats['products'] ?></span>
                    <span class="lbl">Products Forecasted</span>
                </div>
                <div class="stat-item">
                    <span class="num"><?= $stats['best_r2'] > 0 ? number_format($stats['best_r2']*100,1).'%' : 'N/A' ?></span>
                    <span class="lbl">Best R² Score</span>
                </div>
            </div>
            <div style="padding: 0 20px 20px;">
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <span>System uses <strong>Linear Regression</strong> and <strong>Random Forest</strong> models</span>
                </div>
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <span>Dataset: <strong>2,310 records</strong> across <strong>105 products</strong>, 7 categories (Jan 2024 – Oct 2025)</span>
                </div>
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <span>Best model overall: <strong><?= htmlspecialchars($stats['best_model']) ?><?= $stats['best_r2'] > 0 ? ' (R²='.number_format($stats['best_r2'], 4).')' : '' ?></strong></span>
                </div>
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <span>All forecasts stored securely in <strong>MySQL database</strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="pw-card">
        <h3>🔒 Change Password</h3>
        <?php if ($success_msg): ?>
            <div class="alert-success">✅ <?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert-error">❌ <?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
        <form method="POST" action="profile.php">
            <div class="form-group">
                <label>Current Password</label>
                <div style="position:relative;">
                    <input type="password" id="current_password" name="current_password" class="form-control" required placeholder="Enter current password" style="padding-right:40px;">
                    <span onclick="togglePw('current_password', this)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;user-select:none;">Show</span>
                </div>
            </div>
            <div class="form-group">
                <label>New Password</label>
                <div style="position:relative;">
                    <input type="password" id="new_password" name="new_password" class="form-control" required placeholder="At least 6 characters" style="padding-right:40px;">
                    <span onclick="togglePw('new_password', this)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;user-select:none;">Show</span>
                </div>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <div style="position:relative;">
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Repeat new password" style="padding-right:40px;">
                    <span onclick="togglePw('confirm_password', this)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;user-select:none;">Show</span>
                </div>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
            <script>
            function togglePw(id, icon) {
                const field = document.getElementById(id);
                if (field.type === 'password') { field.type = 'text'; icon.textContent = 'Hide'; }
                else { field.type = 'password'; icon.textContent = 'Show'; }
            }
            </script>
        </form>
    </div>

    <!-- Quick Actions -->
    <div class="card-grid">
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">Forecast History</h3>
                <p class="card-text">View all your past forecast sessions and results.</p>
                <a href="history.php" class="btn btn-primary">View History</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">New Forecast</h3>
                <p class="card-text">Upload new sales data to generate a fresh forecast.</p>
                <a href="upload_data.php" class="btn btn-primary">Upload CSV</a>
            </div>
        </div>
        <div class="card feature-card">
            <div class="card-body">
                <h3 class="card-title">Latest Results</h3>
                <p class="card-text">View the most recent demand forecast and model metrics.</p>
                <a href="results.php" class="btn btn-primary">View Results</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>