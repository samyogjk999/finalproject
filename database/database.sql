CREATE DATABASE IF NOT EXISTS inventory_db; 
USE inventory_db; 


CREATE TABLE IF NOT EXISTS users ( 
user_id INT AUTO_INCREMENT PRIMARY KEY, 
name VARCHAR(100) NOT NULL, 
email VARCHAR(100) NOT NULL UNIQUE, 
password_hash VARCHAR(255) NOT NULL, 
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
); 

CREATE TABLE IF NOT EXISTS uploads ( 
upload_id INT AUTO_INCREMENT PRIMARY KEY, 
user_id INT NOT NULL, 
upload_filename VARCHAR(255) NOT NULL, 
upload_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
FOREIGN KEY (user_id) REFERENCES users(user_id) 
); 

CREATE TABLE IF NOT EXISTS forecasts (
    forecast_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    category VARCHAR(100),
    monthly_sales INT NOT NULL,
    time_period VARCHAR(7) NOT NULL,  -- Format 'YYYY-MM'
    price DECIMAL(10,2) DEFAULT NULL,
    stock_level INT DEFAULT NULL,
    promotion VARCHAR(50) DEFAULT NULL,
    predicted_demand INT NOT NULL,
    model_used VARCHAR(100) NOT NULL,
    mae FLOAT DEFAULT NULL,
    rmse FLOAT DEFAULT NULL,
    r2_score FLOAT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Added: one row per forecast "session" (one CSV upload -> one run).
-- Powers history.php (session list) and profile.php (run counts).
CREATE TABLE IF NOT EXISTS forecast_runs (
    run_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    upload_id INT DEFAULT NULL,
    upload_filename VARCHAR(255) NOT NULL,
    model_used VARCHAR(100) NOT NULL,
    status VARCHAR(50) DEFAULT 'completed',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (upload_id) REFERENCES uploads(upload_id)
);

-- Added: one row per model per run (LR and RF each get a row).
-- Powers the LR/RF R² comparison columns on history.php and best_r2 on profile.php.
CREATE TABLE IF NOT EXISTS model_metrics (
    metric_id INT AUTO_INCREMENT PRIMARY KEY,
    run_id INT NOT NULL,
    model_name VARCHAR(100) NOT NULL,
    mae FLOAT NOT NULL,
    rmse FLOAT NOT NULL,
    r2_score FLOAT NOT NULL,
    FOREIGN KEY (run_id) REFERENCES forecast_runs(run_id)
);

-- Added: one row per product per run, with per-product confidence and suggestion text.
-- Powers the "product count per run" stat on history.php and results.php's detailed table.
CREATE TABLE IF NOT EXISTS forecast_results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    run_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) DEFAULT NULL,
    input_sales INT NOT NULL,
    time_period VARCHAR(7) NOT NULL,
    price DECIMAL(10,2) DEFAULT NULL,
    stock_level INT DEFAULT NULL,
    promotion VARCHAR(50) DEFAULT NULL,
    predicted_demand INT NOT NULL,
    confidence_score DECIMAL(5,2) DEFAULT NULL,
    suggestion VARCHAR(255) DEFAULT NULL,
    model_used VARCHAR(100) NOT NULL DEFAULT 'Random Forest',
    FOREIGN KEY (run_id) REFERENCES forecast_runs(run_id)
);