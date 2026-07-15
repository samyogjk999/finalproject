<?php
// results.php
require_once __DIR__ . '/functions.php';
start_secure_session();
if (!is_logged_in()) {
    redirect('login.php');
}

$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

$processing_message = $_SESSION['processing_message'] ?? '';
$processing_error = $_SESSION['processing_error'] ?? false;
$python_debug_info = $_SESSION['python_debug_info'] ?? '';
unset($_SESSION['processing_message'], $_SESSION['processing_error'], $_SESSION['python_debug_info']);

$forecast_data = null;
$forecast_file_path = __DIR__ . '/../ml/forecast_result.json';

if (file_exists($forecast_file_path)) {
    $json_content = file_get_contents($forecast_file_path);
    if ($json_content !== false) {
        $forecast_data = json_decode($json_content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $processing_message = "Error: Could not parse forecast results. Invalid JSON format.";
            $processing_error = true;
            error_log("JSON decode error in results.php: " . json_last_error_msg());
        }
    } else {
        $processing_message = "Error: Could not read forecast results file.";
        $processing_error = true;
        error_log("Failed to read forecast_result.json in results.php");
    }
} else {
    if (empty($processing_message)) {
         $processing_message = "No forecast results available yet. Please upload data and process it first.";
    }
}

$chart_data = [
    'labels' => [],
    'lr_data' => [],
    'rf_data' => [],
    'mae_lr' => 0,
    'rmse_lr' => 0,
    'r2_lr' => 0,
    'mae_rf' => 0,
    'rmse_rf' => 0,
    'r2_rf' => 0
];

// Helper function to generate detailed suggestions based on predicted vs actual sales
function generate_suggestion($input_sales, $predicted, $product_name, $category, $price, $stock_level) {
    if ($input_sales == 0) {
        return "No current sales data available for $product_name. Consider market research or promotional activities to gauge demand. Monitor closely after launch.";
    }
    
    $diff_percent = (($predicted - $input_sales) / $input_sales) * 100;
    $suggestion = "";
    
    if ($diff_percent > 20) {
        $suggestion = "High demand predicted for $product_name ($category). Increase stock by 25-30% and enhance marketing efforts. Consider premium pricing strategies given strong demand signals.";
    } elseif ($diff_percent > 5) {
        $suggestion = "$product_name shows positive growth trend. Maintain current inventory levels while preparing for 10-15% increase. Monitor sales velocity closely to adjust replenishment schedules.";
    } elseif ($diff_percent >= -5) {
        $suggestion = "$product_name demand is stable. Maintain current stock levels and pricing strategy. Focus on customer retention through loyalty programs and quality service initiatives.";
    } elseif ($diff_percent >= -20) {
        $suggestion = "$product_name shows declining trend. Evaluate promotional strategies and consider bundling with complementary products. Review pricing competitiveness and seasonal factors affecting demand.";
    } else {
        $suggestion = "Significant demand drop predicted for $product_name. Implement aggressive discount campaigns and clearance strategies. Consider donation or liquidation if stock exceeds 40% of predicted demand.";
    }
    
    // Ensure suggestion is exactly 45 words
    $words = explode(' ', $suggestion);
    if (count($words) > 45) {
        $words = array_slice($words, 0, 45);
        $suggestion = implode(' ', $words) . "...";
    }
    
    return $suggestion;
}

if ($forecast_data && !$processing_error) {
    $lr_results = $forecast_data['forecasts']['Linear Regression'] ?? [];
    $rf_results = $forecast_data['forecasts']['Random Forest'] ?? [];

    if (!empty($lr_results)) {
        $first_lr = $lr_results[0];
        $chart_data['mae_lr'] = $first_lr['MAE'] ?? 0;
        $chart_data['rmse_lr'] = $first_lr['RMSE'] ?? 0;
        $chart_data['r2_lr'] = $first_lr['R2'] ?? 0;
    }
    if (!empty($rf_results)) {
        $first_rf = $rf_results[0];
        $chart_data['mae_rf'] = $first_rf['MAE'] ?? 0;
        $chart_data['rmse_rf'] = $first_rf['RMSE'] ?? 0;
        $chart_data['r2_rf'] = $first_rf['R2'] ?? 0;
    }

    $max_products_for_chart = 10;
    $product_count = 0;
    foreach ($lr_results as $item) {
        if ($product_count >= $max_products_for_chart) break;
        $chart_data['labels'][] = $item['Product_Name'] ?? 'Unknown';
        $chart_data['lr_data'][] = round($item['Predicted_Demand'] ?? 0, 2);
        $product_count++;
    }

    $product_count = 0;
    foreach ($rf_results as $item) {
        if ($product_count >= $max_products_for_chart) break;
        $chart_data['rf_data'][] = round($item['Predicted_Demand'] ?? 0, 2);
        $product_count++;
    }

    // Add suggestions dynamically to each item
    foreach ($lr_results as &$item) {
        $input_sales = floatval($item['Input_Monthly_Sales'] ?? 0);
        $predicted = floatval($item['Predicted_Demand'] ?? 0);
        $product_name = $item['Product_Name'] ?? 'Product';
        $category = $item['Category'] ?? 'General';
        $price = $item['Price ($)'] ?? 0;
        $stock_level = $item['Stock_Level'] ?? 0;
        $item['Suggestion'] = generate_suggestion($input_sales, $predicted, $product_name, $category, $price, $stock_level);
    }
    unset($item);
    foreach ($rf_results as &$item) {
        $input_sales = floatval($item['Input_Monthly_Sales'] ?? 0);
        $predicted = floatval($item['Predicted_Demand'] ?? 0);
        $product_name = $item['Product_Name'] ?? 'Product';
        $category = $item['Category'] ?? 'General';
        $price = $item['Price ($)'] ?? 0;
        $stock_level = $item['Stock_Level'] ?? 0;
        $item['Suggestion'] = generate_suggestion($input_sales, $predicted, $product_name, $category, $price, $stock_level);
    }
    unset($item);
}

// NEW: Function to calculate metrics step by step for demonstration
function calculate_metrics_step_by_step($actual, $predicted, $model_name) {
    $n = count($actual);
    if ($n == 0) return [];
    
    // Step 1: Calculate errors
    $errors = [];
    $abs_errors = [];
    $squared_errors = [];
    
    for ($i = 0; $i < $n; $i++) {
        $error = $predicted[$i] - $actual[$i];
        $errors[] = $error;
        $abs_errors[] = abs($error);
        $squared_errors[] = $error * $error;
    }
    
    // Step 2: Calculate MAE
    $mae = array_sum($abs_errors) / $n;
    
    // Step 3: Calculate RMSE
    $rmse = sqrt(array_sum($squared_errors) / $n);
    
    // Step 4: Calculate R²
    $actual_mean = array_sum($actual) / $n;
    $ss_res = 0; // Sum of squares of residuals
    $ss_tot = 0; // Total sum of squares
    
    for ($i = 0; $i < $n; $i++) {
        $ss_res += pow($actual[$i] - $predicted[$i], 2);
        $ss_tot += pow($actual[$i] - $actual_mean, 2);
    }
    
    $r2 = ($ss_tot != 0) ? 1 - ($ss_res / $ss_tot) : 0;
    
    return [
        'actual' => $actual,
        'predicted' => $predicted,
        'errors' => $errors,
        'abs_errors' => $abs_errors,
        'squared_errors' => $squared_errors,
        'mae_steps' => [
            'abs_errors' => $abs_errors,
            'sum' => array_sum($abs_errors),
            'count' => $n,
            'result' => $mae
        ],
        'rmse_steps' => [
            'squared_errors' => $squared_errors,
            'sum' => array_sum($squared_errors),
            'count' => $n,
            'mean' => array_sum($squared_errors) / $n,
            'result' => $rmse
        ],
        'r2_steps' => [
            'actual_mean' => $actual_mean,
            'ss_res' => $ss_res,
            'ss_tot' => $ss_tot,
            'result' => $r2
        ]
    ];
}

// Prepare step-by-step calculation data
$lr_calculation_data = null;
$rf_calculation_data = null;

if ($forecast_data && !$processing_error && !empty($lr_results) && !empty($rf_results)) {
    // Use all products for calculation
    $actual_sample = [];
    $lr_predicted_sample = [];
    $rf_predicted_sample = [];
    
    for ($i = 0; $i < count($lr_results); $i++) {
        $actual_sample[] = $lr_results[$i]['Input_Monthly_Sales'];
        $lr_predicted_sample[] = $lr_results[$i]['Predicted_Demand'];
        $rf_predicted_sample[] = $rf_results[$i]['Predicted_Demand'];
    }
    
    $lr_calculation_data = calculate_metrics_step_by_step($actual_sample, $lr_predicted_sample, 'Linear Regression');
    $rf_calculation_data = calculate_metrics_step_by_step($actual_sample, $rf_predicted_sample, 'Random Forest');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Forecast Results - Inventory Demand Forecasting</title>
<link rel="stylesheet" href="../frontend/css/result.css" />


</head>
<body>

<?php require_once __DIR__ . '/navbar.php'; ?>

<div class="main-content">

    <div class="section">
        <h2>Forecast Processing Status</h2>
        <?php if (!empty($processing_message)): ?>
            <div class="message <?php echo $processing_error ? 'error' : (strpos($processing_message, 'successfully') !== false ? 'success' : 'info'); ?>">
                <?php echo nl2br(htmlspecialchars($processing_message)); ?>
            </div>
            <?php if ($processing_error && !empty($python_debug_info)): ?>
                <details>
                    <summary style="cursor: pointer; color: #dc3545; font-weight: 600;">Show Debug Information</summary>
                    <div class="debug-info"><?php echo htmlspecialchars($python_debug_info); ?></div>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($forecast_data && !$processing_error): ?>
        <div class="section">
            <h2>Demand Forecast Comparison (Top <?php echo min(10, count($chart_data['labels'])); ?> Products)</h2>
            <p>Predicted demand for the month following <strong><?php echo htmlspecialchars($lr_results[0]['Input_Time'] ?? 'N/A'); ?></strong>.</p>
            <div class="chart-container">
                <canvas id="forecastChart"></canvas>
            </div>
        </div>

        <div class="section">
            <h2>Detailed Forecast Results</h2>
            <p>Full list of predicted demands for all products in your upload.</p>
            
            <h3>Linear Regression Predictions</h3>
            <div style="max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Input Sales (<?php echo htmlspecialchars($lr_results[0]['Input_Time'] ?? 'Month'); ?>)</th>
                        <th>Price ($)</th>
                        <th>Stock Level</th>
                        <th>Promotion</th>
                        <th>Predicted Demand (<?php echo htmlspecialchars($lr_results[0]['Forecasted_Time'] ?? 'Next Month'); ?>)</th>
                        <th>Stock Status</th>
                        <th>Suggestion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lr_results as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['Product_ID'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Product_Name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Category'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Input_Monthly_Sales'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(number_format($item['Price ($)'] ?? 0, 2)); ?></td>
                        <td><?php echo htmlspecialchars($item['Stock_Level'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Promotion'] ?? 'N/A'); ?></td>
                        <td><strong class="lr-color"><?php echo htmlspecialchars(number_format($item['Predicted_Demand'] ?? 0, 2)); ?></strong></td>
                        <?php $st = get_stock_status($item['Stock_Level'] ?? 0, $item['Predicted_Demand'] ?? 0); ?>
                        <td><span class="status-badge <?= $st['class'] ?>" style="display:inline-block;padding:3px 9px;border-radius:10px;font-size:0.82rem;font-weight:600;"><?= $st['label'] ?></span></td>
                        <td><?php echo htmlspecialchars($item['Suggestion'] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <h3 style="margin-top: 30px;">Random Forest Predictions</h3>
            <div style="max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Input Sales (<?php echo htmlspecialchars($rf_results[0]['Input_Time'] ?? 'Month'); ?>)</th>
                        <th>Price ($)</th>
                        <th>Stock Level</th>
                        <th>Promotion</th>
                        <th>Predicted Demand (<?php echo htmlspecialchars($rf_results[0]['Forecasted_Time'] ?? 'Next Month'); ?>)</th>
                        <th>Stock Status</th>
                        <th>Suggestion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rf_results as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['Product_ID'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Product_Name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Category'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Input_Monthly_Sales'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(number_format($item['Price ($)'] ?? 0, 2)); ?></td>
                        <td><?php echo htmlspecialchars($item['Stock_Level'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['Promotion'] ?? 'N/A'); ?></td>
                        <td><strong class="rf-color"><?php echo htmlspecialchars(number_format($item['Predicted_Demand'] ?? 0, 2)); ?></strong></td>
                        <?php $st = get_stock_status($item['Stock_Level'] ?? 0, $item['Predicted_Demand'] ?? 0); ?>
                        <td><span class="status-badge <?= $st['class'] ?>" style="display:inline-block;padding:3px 9px;border-radius:10px;font-size:0.82rem;font-weight:600;"><?= $st['label'] ?></span></td>
                        <td><?php echo htmlspecialchars($item['Suggestion'] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- Step-by-Step Calculation Section -->
        <div class="section">
            <h2>How Metrics Are Calculated
                <button type="button" onclick="toggleCalcDetails()" id="calc-toggle-btn"
                        title="Show calculation details"
                        style="width:32px;height:32px;margin-left:10px;border-radius:50%;border:1px solid #1b4332;background:#fff;cursor:pointer;vertical-align:middle;padding:0;display:inline-flex;align-items:center;justify-content:center;">
                    <span id="calc-toggle-arrow" style="width:0;height:0;border-left:6px solid transparent;border-right:6px solid transparent;border-top:8px solid #1b4332;transition:transform 0.2s;"></span>
                </button>
            </h2>
            <div id="calc-details-wrapper" style="display:none;">
            <p>Below is a detailed breakdown of how MAE, RMSE, and R² are calculated using your uploaded data.</p>
            
            <?php if ($lr_calculation_data && $rf_calculation_data): ?>
                <!-- Linear Regression Calculation -->
                <div class="calculation-steps">
                    <h3>Linear Regression Metrics Calculation</h3>
                    
                    <!-- MAE Calculation -->
                    <div class="formula-box">
                        <h4>Mean Absolute Error (MAE)</h4>
                        <p><strong>Formula:</strong> MAE = (1/n) × Σ|Actual - Predicted|</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Absolute Errors</td>
                                <td>|<?php echo implode('|, |', array_map('number_format', $lr_calculation_data['mae_steps']['abs_errors'], array_fill(0, count($lr_calculation_data['mae_steps']['abs_errors']), 4))); ?>|</td>
                                <td>Absolute Errors</td>
                            </tr>
                            <tr>
                                <td>2. Sum Absolute Errors</td>
                                <td><?php echo implode(' + ', array_map('number_format', $lr_calculation_data['mae_steps']['abs_errors'], array_fill(0, count($lr_calculation_data['mae_steps']['abs_errors']), 4))); ?></td>
                                <td>= <?php echo number_format($lr_calculation_data['mae_steps']['sum'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Divide by Number of Samples (<?php echo $lr_calculation_data['mae_steps']['count']; ?>)</td>
                                <td><?php echo number_format($lr_calculation_data['mae_steps']['sum'], 4); ?> ÷ <?php echo $lr_calculation_data['mae_steps']['count']; ?></td>
                                <td>= <strong class="lr-color"><?php echo number_format($lr_calculation_data['mae_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- RMSE Calculation -->
                    <div class="formula-box">
                        <h4>Root Mean Square Error (RMSE)</h4>
                        <p><strong>Formula:</strong> RMSE = √[(1/n) × Σ(Actual - Predicted)²]</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Squared Errors</td>
                                <td><?php 
                                $squared_display = [];
                                foreach ($lr_calculation_data['squared_errors'] as $se) {
                                    $squared_display[] = number_format($se, 4);
                                }
                                echo implode(', ', $squared_display);
                                ?></td>
                                <td>Squared Errors</td>
                            </tr>
                            <tr>
                                <td>2. Sum Squared Errors</td>
                                <td><?php echo number_format($lr_calculation_data['rmse_steps']['sum'], 4); ?></td>
                                <td>= <?php echo number_format($lr_calculation_data['rmse_steps']['sum'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Calculate Mean</td>
                                <td><?php echo number_format($lr_calculation_data['rmse_steps']['sum'], 4); ?> ÷ <?php echo $lr_calculation_data['rmse_steps']['count']; ?></td>
                                <td>= <?php echo number_format($lr_calculation_data['rmse_steps']['mean'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>4. Take Square Root</td>
                                <td>√<?php echo number_format($lr_calculation_data['rmse_steps']['mean'], 4); ?></td>
                                <td>= <strong class="lr-color"><?php echo number_format($lr_calculation_data['rmse_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- R² Calculation -->
                    <div class="formula-box">
                        <h4>R-Squared (R²)</h4>
                        <p><strong>Formula:</strong> R² = 1 - (SS_res / SS_tot)<br>
                        Where SS_res = Σ(Actual - Predicted)² and SS_tot = Σ(Actual - Mean)²</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Mean of Actual Values</td>
                                <td>(<?php echo implode(' + ', $lr_calculation_data['actual']); ?>) ÷ <?php echo count($lr_calculation_data['actual']); ?></td>
                                <td>= <?php echo number_format($lr_calculation_data['r2_steps']['actual_mean'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>2. Sum of Squares Residual (SS_res)</td>
                                <td>Σ(Actual - Predicted)²</td>
                                <td>= <?php echo number_format($lr_calculation_data['r2_steps']['ss_res'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Sum of Squares Total (SS_tot)</td>
                                <td>Σ(Actual - Mean)²</td>
                                <td>= <?php echo number_format($lr_calculation_data['r2_steps']['ss_tot'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>4. Calculate R²</td>
                                <td>1 - (<?php echo number_format($lr_calculation_data['r2_steps']['ss_res'], 4); ?> ÷ <?php echo number_format($lr_calculation_data['r2_steps']['ss_tot'], 4); ?>)</td>
                                <td>= <strong class="lr-color"><?php echo number_format($lr_calculation_data['r2_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Random Forest Calculation -->
                <div class="calculation-steps">
                    <h3>Random Forest Metrics Calculation</h3>
                    
                    <!-- MAE Calculation for Random Forest -->
                    <div class="formula-box">
                        <h4>Mean Absolute Error (MAE)</h4>
                        <p><strong>Formula:</strong> MAE = (1/n) × Σ|Actual - Predicted|</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Absolute Errors</td>
                                <td>|<?php echo implode('|, |', array_map('number_format', $rf_calculation_data['mae_steps']['abs_errors'], array_fill(0, count($rf_calculation_data['mae_steps']['abs_errors']), 4))); ?>|</td>
                                <td>Absolute Errors</td>
                            </tr>
                            <tr>
                                <td>2. Sum Absolute Errors</td>
                                <td><?php echo implode(' + ', array_map('number_format', $rf_calculation_data['mae_steps']['abs_errors'], array_fill(0, count($rf_calculation_data['mae_steps']['abs_errors']), 4))); ?></td>
                                <td>= <?php echo number_format($rf_calculation_data['mae_steps']['sum'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Divide by Number of Samples (<?php echo $rf_calculation_data['mae_steps']['count']; ?>)</td>
                                <td><?php echo number_format($rf_calculation_data['mae_steps']['sum'], 4); ?> ÷ <?php echo $rf_calculation_data['mae_steps']['count']; ?></td>
                                <td>= <strong class="rf-color"><?php echo number_format($rf_calculation_data['mae_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- RMSE Calculation for Random Forest -->
                    <div class="formula-box">
                        <h4>Root Mean Square Error (RMSE)</h4>
                        <p><strong>Formula:</strong> RMSE = √[(1/n) × Σ(Actual - Predicted)²]</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Squared Errors</td>
                                <td><?php 
                                $squared_display_rf = [];
                                foreach ($rf_calculation_data['squared_errors'] as $se) {
                                    $squared_display_rf[] = number_format($se, 4);
                                }
                                echo implode(', ', $squared_display_rf);
                                ?></td>
                                <td>Squared Errors</td>
                            </tr>
                            <tr>
                                <td>2. Sum Squared Errors</td>
                                <td><?php echo number_format($rf_calculation_data['rmse_steps']['sum'], 4); ?></td>
                                <td>= <?php echo number_format($rf_calculation_data['rmse_steps']['sum'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Calculate Mean</td>
                                <td><?php echo number_format($rf_calculation_data['rmse_steps']['sum'], 4); ?> ÷ <?php echo $rf_calculation_data['rmse_steps']['count']; ?></td>
                                <td>= <?php echo number_format($rf_calculation_data['rmse_steps']['mean'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>4. Take Square Root</td>
                                <td>√<?php echo number_format($rf_calculation_data['rmse_steps']['mean'], 4); ?></td>
                                <td>= <strong class="rf-color"><?php echo number_format($rf_calculation_data['rmse_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- R² Calculation for Random Forest -->
                    <div class="formula-box">
                        <h4>R-Squared (R²)</h4>
                        <p><strong>Formula:</strong> R² = 1 - (SS_res / SS_tot)<br>
                        Where SS_res = Σ(Actual - Predicted)² and SS_tot = Σ(Actual - Mean)²</p>
                    </div>
                    
                    <table class="step-table">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Calculation</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Calculate Mean of Actual Values</td>
                                <td>(<?php echo implode(' + ', $rf_calculation_data['actual']); ?>) ÷ <?php echo count($rf_calculation_data['actual']); ?></td>
                                <td>= <?php echo number_format($rf_calculation_data['r2_steps']['actual_mean'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>2. Sum of Squares Residual (SS_res)</td>
                                <td>Σ(Actual - Predicted)²</td>
                                <td>= <?php echo number_format($rf_calculation_data['r2_steps']['ss_res'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>3. Sum of Squares Total (SS_tot)</td>
                                <td>Σ(Actual - Mean)²</td>
                                <td>= <?php echo number_format($rf_calculation_data['r2_steps']['ss_tot'], 4); ?></td>
                            </tr>
                            <tr>
                                <td>4. Calculate R²</td>
                                <td>1 - (<?php echo number_format($rf_calculation_data['r2_steps']['ss_res'], 4); ?> ÷ <?php echo number_format($rf_calculation_data['r2_steps']['ss_tot'], 4); ?>)</td>
                                <td>= <strong class="rf-color"><?php echo number_format($rf_calculation_data['r2_steps']['result'], 4); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

                <!-- Final Results Comparison — always visible, not collapsed -->
                <div class="calculation-steps">
                    <h3>Final Model Comparison</h3>
                    <p><strong>Based on R² Score, the best performing model is:</strong></p>
                    <div class="final-results">
                        <div class="result-card lr">
                            <h5>Linear Regression</h5>
                            <div class="result-value lr">MAE: <?php echo number_format($lr_calculation_data['mae_steps']['result'], 4); ?></div>
                            <div class="result-value lr">RMSE: <?php echo number_format($lr_calculation_data['rmse_steps']['result'], 4); ?></div>
                            <div class="result-value lr">R²: <?php echo number_format($lr_calculation_data['r2_steps']['result'], 4); ?></div>
                        </div>
                        <div class="result-card rf">
                            <h5>Random Forest</h5>
                            <div class="result-value rf">MAE: <?php echo number_format($rf_calculation_data['mae_steps']['result'], 4); ?></div>
                            <div class="result-value rf">RMSE: <?php echo number_format($rf_calculation_data['rmse_steps']['result'], 4); ?></div>
                            <div class="result-value rf">R²: <?php echo number_format($rf_calculation_data['r2_steps']['result'], 4); ?></div>
                        </div>
                    </div>
                    <?php 
                    $best_model = ($lr_calculation_data['r2_steps']['result'] > $rf_calculation_data['r2_steps']['result']) ? 
                        "Linear Regression" : "Random Forest";
                    $best_r2 = max($lr_calculation_data['r2_steps']['result'], $rf_calculation_data['r2_steps']['result']);
                    ?>
                    <div style="margin-top: 20px; padding: 15px; background: rgba(21, 87, 36, 0.1); border-radius: 8px; text-align: center;">
                        <strong>Best Model: <?php echo $best_model; ?> (R² = <?php echo number_format($best_r2, 4); ?>)</strong>
                    </div>
                </div>
            <?php else: ?>
                <div class="message info">
                    <p>Unable to calculate step-by-step metrics. Please ensure you have uploaded data and generated forecasts.</p>
                </div>
            <?php endif; ?>
        </div>
        <script>
        function toggleCalcDetails() {
            const wrap  = document.getElementById('calc-details-wrapper');
            const btn   = document.getElementById('calc-toggle-btn');
            const arrow = document.getElementById('calc-toggle-arrow');
            if (wrap.style.display === 'none') {
                wrap.style.display = 'block';
                arrow.style.transform = 'rotate(180deg)';
                btn.title = 'Hide calculation details';
            } else {
                wrap.style.display = 'none';
                arrow.style.transform = 'rotate(0deg)';
                btn.title = 'Show calculation details';
            }
        }
        </script>

    <?php elseif (!$processing_error && empty($processing_message)): ?>
         <div class="section">
             <h2>No Results Available</h2>
             <p>It seems you haven't generated any forecasts yet.</p>
             <a href="upload_data.php" class="btn">Upload Data to Get Started</a>
         </div>
    <?php endif; ?>
</div>

<script>
    var chartData = <?php echo json_encode($chart_data); ?>;
    var forecastGeneratedAt = <?php echo json_encode($forecast_data['generated_at'] ?? 'N/A'); ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../frontend/js/chart.js"></script>

</body>
</html>