# Inventory Demand Forecasting for Small Business

A full-stack web application that helps small businesses forecast product demand using machine learning. Built as a final year project for the BSc CSIT program at Asian College of Higher Studies (Tribhuvan University).

## Overview

Small businesses often struggle to predict how much stock to order, leading to overstocking or stockouts. This system lets a business owner upload historical sales data (CSV) and get demand forecasts for their products, powered by trained regression models — with a simple, no-code web interface.

## Features

- User registration and login
- CSV upload for historical sales/inventory data
- Automated demand forecasting using **Random Forest** and **Linear Regression**
- Forecast history tracking per user
- Business insights dashboard
- Visual charts of forecast results

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript, Chart.js |
| Backend | PHP |
| Database | MySQL |
| Machine Learning | Python, scikit-learn, pandas |
| Dev Environment | XAMPP (Apache + MySQL) |

## Model Results

Two models were trained and compared on a 2,310-row monthly product-sales dataset (1,963 training / 347 test, 85/15 split), with engineered features (lag features, rolling averages, price/promotion interactions):

| Model | MAE | RMSE | R² Score |
|---|---|---|---|
| Linear Regression | 21.79 | 28.66 | 0.8653 |
| **Random Forest (tuned)** | **16.38** | **22.89** | **0.9141** |

Random Forest was selected as the production model based on this result. *(Results independently reproduced by running `train_model.py` — verified accurate as of the current codebase.)*

## Project Structure

```
inventory/
├── index.php                  # Entry point
├── backend/                   # PHP server-side logic
│   ├── config.php             # DB connection + path constants
│   ├── functions.php          # Reusable helper functions
│   ├── login.php / register.php / logout.php
│   ├── dashboard.php          # Main dashboard
│   ├── upload_data.php        # CSV upload + history
│   ├── process_upload.php     # Triggers Python forecast
│   └── results.php            # Displays forecast results
├── frontend/                  # UI assets (CSS, JS, images)
├── ml/                        # Python ML pipeline
│   ├── train_model.py         # Trains Random Forest / Linear Regression
│   ├── forecast.py            # Generates forecasts
│   └── data/training.csv      # Training dataset
├── uploads/                   # Sample user-uploaded CSVs
└── database/database.sql      # Full database schema (6 tables)
```

## How to Run Locally

1. Copy this folder into `C:\xampp\htdocs\inventory\`
2. Start XAMPP → start Apache and MySQL
3. Open phpMyAdmin → create database `inventory_db` → import `database/database.sql`
4. Open a terminal in the `ml/` folder and run:
   ```
   python train_model.py
   ```
5. Open `http://localhost/inventory/` in your browser
6. Register → Log in → Upload CSV → Run Forecast → View Results

## Author

**Samyog Jung Karki** — BSc CSIT, Asian College of Higher Studies (Tribhuvan University)

Built with groupmates Abhi Thapa Magar and Shisir Aaryal, under the supervision of Dr. Mohan Maharjan.

---

*This project was developed and defended as a final year requirement for the TU BSc CSIT program, including a TU external defense with subsequent revisions to strengthen the web application and forecasting pipeline.*