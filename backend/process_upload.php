<?php
// process_upload.php
// Calls the Python forecast script and redirects to results.

require_once __DIR__ . '/functions.php';
start_secure_session();
if (!is_logged_in()) redirect('login.php');

$logged_in_user_id   = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

// Paths — now pointing to correct folders
$user_upload_path    = ROOT_PATH . 'uploads/user_upload.csv';
$forecast_script     = ROOT_PATH . 'ml/forecast.py';
$ml_dir              = ROOT_PATH . 'ml/';

$processing_message = '';
$processing_error   = false;
$python_output      = '';
$return_code        = -1;

if (!file_exists($user_upload_path)) {
    $processing_message = "Error: No uploaded file found. Please upload your CSV data first.";
    $processing_error   = true;
} elseif (!file_exists($forecast_script)) {
    $processing_message = "Error: Forecasting script not found. Please contact the administrator.";
    $processing_error   = true;
    error_log("Missing forecast.py at: $forecast_script");
} else {
    // Change working directory to ml/ so forecast.py can find model .pkl files
    // Pass the logged-in user_id as an argument so forecast_runs/forecasts are
    // saved under the correct account (previously always saved as user_id=0,
    // which is why History/Profile showed 0 despite forecasts actually running).
    $command = 'cd ' . escapeshellarg($ml_dir) . ' && python forecast.py ' . escapeshellarg($logged_in_user_id) . ' 2>&1';
    exec($command, $full_output, $return_code);
    $python_output = implode("\n", $full_output);

    if ($return_code === 0) {
        $processing_message = "Forecasting completed successfully.";
    } else {
        $processing_message = "Error occurred during forecasting. Please check your data format.";
        $processing_error   = true;
        error_log("forecast.py failed (code $return_code): $python_output");
    }
}

$_SESSION['processing_message'] = $processing_message;
$_SESSION['processing_error']   = $processing_error;
if ($processing_error) {
    $_SESSION['python_debug_info'] = "Return Code: $return_code\nOutput:\n" . htmlspecialchars($python_output);
}

redirect('results.php');
?>