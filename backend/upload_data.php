<?php
// upload_data.php
// Page for users to upload their recent sales data CSV file.

require_once __DIR__ . '/functions.php'; // Include functions for session check, etc.
// config.php is included via functions.php

// Start a secure session
start_secure_session();

// Check if the user is logged in. If not, redirect to login page.
if (!is_logged_in()) {
    redirect('login.php');
}

// Initialize variables
$upload_message = '';
$upload_successful = false;

// Get user information from session
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['user_name'] ?? 'User';

// Handle file upload on POST request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"])) {
    // Define upload directory and allowed file types
    $target_dir = ROOT_PATH . 'uploads/'; // uploads/ folder
    // The uploaded file will overwrite user_upload.csv
    $target_file = $target_dir . "user_upload.csv";
    $uploadOk = 1;
    $fileType = strtolower(pathinfo($_FILES["csv_file"]["name"], PATHINFO_EXTENSION));

    // Check if file is a CSV
    if ($fileType != "csv") {
        $upload_message = "Sorry, only CSV files are allowed.";
        $uploadOk = 0;
    }

    // Check file size (e.g., limit to 5MB = 5 * 1024 * 1024 bytes)
    if ($_FILES["csv_file"]["size"] > 5242880) {
        $upload_message = "Sorry, your file is too large (max 5MB).";
        $uploadOk = 0;
    }

    // Check if $uploadOk is set to 0 by an error
    if ($uploadOk == 0) {
        $upload_message = "Your file was not uploaded. " . $upload_message;
    // if everything is ok, try to upload file
    } else {
        // Attempt to move the uploaded file to the target location, overwriting the previous one
        if (move_uploaded_file($_FILES["csv_file"]["tmp_name"], $target_file)) {
            // File uploaded successfully
            $upload_successful = true;
            $upload_message = "The file ". htmlspecialchars(basename($_FILES["csv_file"]["name"])). " has been uploaded successfully as 'user_upload.csv'.";
            
            // --- Save Upload Record to Database ---
            // Get the original filename
            $original_filename = basename($_FILES["csv_file"]["name"]);
            if (saveUploadRecord($GLOBALS['conn'], $logged_in_user_id, $original_filename)) {
                 $upload_message .= " Upload record saved.";
            } else {
                 $upload_message .= " Upload record could not be saved. Please try again.";
                 error_log("Failed to save upload record for user_id: $logged_in_user_id, filename: $original_filename");
            }
            
            // --- Trigger Python Forecasting Script ---
            // This is a simplified trigger. In a more robust system, you might use AJAX or a job queue.
            // For now, we'll redirect to a processing page or show a message.
            // Let's redirect to process_upload.php which will handle the Python call and result display
            // redirect('process_upload.php'); // Uncomment this line later when process_upload.php is ready
            
        } else {
            $upload_message = "Sorry, there was an error uploading your file.";
            error_log("File upload error: " . print_r($_FILES["csv_file"], true));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Data - Inventory Demand Forecasting</title>
    <!-- Link to your main CSS file -->
    <link rel="stylesheet" href="../frontend/css/styles.css?v=2">
    <style>
        :root {
  --color-primary: #065f46;
  --color-primary-light: #10b981;
  --color-success: #28a745;
  --color-success-hover: #218838;
  --color-danger: #dc3545;
  --color-grey-bg: #f9f9f9;
  --color-grey-border: #ddd;
  --color-white: #ffffff;
  --color-text-dark: #333;
  --color-text-light: #6c757d;

  --radius: 8px;
  --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  --transition: 0.3s ease;
}

/* === Global === */
body {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  margin: 0;
  padding: 0;
  background: #eef2f5;
  color: var(--color-text-dark);
  line-height: 1.6;
}

/* === Navbar === */
.navbar {
  background: var(--color-primary);
  color: white;
  padding: 0;
  margin: 0;
}

.navbar ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
}

.navbar li {
  display: flex;
}

.navbar li a,
.navbar li span {
  color: white;
  padding: 14px 20px;
  display: block;
  text-decoration: none;
  transition: background var(--transition);
}

.navbar li a:hover {
  background-color: #047857;
}

.navbar li.logout {
  margin-left: auto;
}

.navbar::after {
  content: "";
  display: table;
  clear: both;
}

/* === Main Content === */
.main-content {
  max-width: 1000px;
  margin: 40px auto;
  padding: 30px;
  background-color: var(--color-white);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  animation: fadeIn 0.6s ease-in-out;
}

/* === Upload Section === */
.upload-section {
  max-width: 600px;
  margin: 0 auto;
  padding: 25px;
  background: var(--color-grey-bg);
  border: 1px solid var(--color-grey-border);
  border-radius: var(--radius);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.upload-section h2 {
  text-align: center;
  margin-top: 0;
  color: var(--color-primary);
  font-size: 1.75rem;
  margin-bottom: 1.5rem;
}

/* === Form === */
.form-group {
  margin-bottom: 1.25rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  color: #444;
  font-weight: 600;
}

.form-group input[type="file"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #bbb;
  border-radius: var(--radius);
  box-sizing: border-box;
  transition: border var(--transition);
}

.form-group input[type="file"]:focus {
  border-color: var(--color-primary-light);
  outline: none;
}

/* === Button === */
.btn-upload {
  width: 100%;
  padding: 12px;
  background-color: var(--color-success);
  color: white;
  border: none;
  border-radius: var(--radius);
  cursor: pointer;
  font-size: 16px;
  font-weight: bold;
  transition: background var(--transition), transform 0.2s;
}

.btn-upload:hover {
  background-color: var(--color-success-hover);
  transform: translateY(-2px);
}

/* === Message Boxes === */
.message {
  padding: 15px;
  margin: 20px 0;
  border-radius: var(--radius);
  font-weight: 500;
}

.message.success {
  background-color: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.message.error {
  background-color: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

/* === Instructions === */
.instructions {
  background-color: #f1f3f5;
  border: 1px solid #d6d8db;
  border-radius: var(--radius);
  padding: 20px;
  margin-top: 30px;
  font-size: 0.95rem;
  color: #495057;
}

.instructions h3 {
  margin-top: 0;
  margin-bottom: 0.5rem;
  color: #374151;
}

.instructions ul {
  padding-left: 20px;
}

.instructions li {
  margin-bottom: 10px;
}

/* === File Info === */
.file-info {
  font-size: 0.85rem;
  color: var(--color-text-light);
  margin-top: 6px;
}

/* === Animation === */
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* === Responsive === */
@media screen and (max-width: 768px) {
  .main-content {
    margin: 20px;
    padding: 20px;
  }

  .upload-section {
    padding: 20px;
  }

  .navbar ul {
    flex-direction: column;
    align-items: stretch;
  }

  .navbar li {
    width: 100%;
    justify-content: center;
  }

  .navbar li.logout {
    margin-left: 0;
  }
}

    </style>
</head>
<body>

    <?php require_once __DIR__ . '/navbar.php'; ?>

    <div class="main-content">
        <div class="upload-section">
            <h2>Upload Recent Sales Data</h2>
            <p>Please upload a CSV file containing your most recent monthly sales data. This data will be used to generate demand forecasts for the upcoming month.</p>

            <?php if (!empty($upload_message)): ?>
                <div class="message <?php echo $upload_successful ? 'success' : 'error'; ?>">
                    <?php echo $upload_message; ?>
                    <?php if ($upload_successful): ?>
                        <p style="margin-top: 10px;"><strong>Next Step:</strong> <a href="process_upload.php">Click here to process the data and generate forecasts.</a></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form id="uploadForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="csv_file">Select CSV File</label>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                    <div class="file-info">File should contain columns: Product_ID, Product_Name, Category, Monthly_Sales, Time, Price ($), Stock_Level, Promotion</div>
                    <div id="fileError" class="error" style="display:none;"></div>
                </div>
                <div class="form-group">
                    <input type="submit" class="btn-upload" value="Upload CSV">
                </div>
            </form>

            <div class="instructions">
                <h3>File Format Instructions</h3>
                <ul>
                    <li>The file <strong>must</strong> be in CSV format.</li>
                    <li>It should contain data for the <strong>most recent month</strong> for which you want to predict the next month's demand.</li>
                    <li>Required columns (in order):
                        <ul>
                            <li><code>Product_ID</code> (Integer)</li>
                            <li><code>Product_Name</code> (String)</li>
                            <li><code>Category</code> (String)</li>
                            <li><code>Monthly_Sales</code> (Integer)</li>
                            <li><code>Time</code> (YYYY-MM format, e.g., 2025-07)</li>
                            <li><code>Price ($)</code> (Numeric)</li>
                            <li><code>Stock_Level</code> (Integer)</li>
                            <li><code>Promotion</code> (Yes/No)</li>
                        </ul>
                    </li>
                    <li>Ensure <code>Stock_Level >= Monthly_Sales</code> for each row.</li>
                    <li>Example row: <code>75,Smart Bulb,Electronics,35,2025-07,19,40,No</code></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Link to the form validation JavaScript -->
    <script src="../frontend/js/form-validation.js"></script>

</body>
</html>