"""
forecast.py — Loads trained models, generates demand forecasts for uploaded data,
and writes results to all 4 DB tables: forecast_runs, model_metrics, forecast_results, forecasts
"""

import pandas as pd
import numpy as np
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
import joblib, json, os, sys
from datetime import datetime
import mysql.connector
from mysql.connector import Error

# ── Paths ──────────────────────────────────────────────────────────────────────
BASE_DIR         = os.path.dirname(os.path.abspath(__file__))
USER_UPLOAD_PATH = os.path.join(BASE_DIR, '..', 'uploads', 'user_upload.csv')
OUTPUT_JSON_PATH = os.path.join(BASE_DIR, 'forecast_result.json')
MODEL_DIR        = BASE_DIR

DB_CONFIG = {
    'host': 'localhost', 'user': 'root',
    'password': '', 'database': 'inventory_db'
}

REQUIRED_COLUMNS = [
    'Product_ID','Product_Name','Category','Monthly_Sales',
    'Time','Price ($)','Stock_Level','Promotion'
]

# ── Load Models ────────────────────────────────────────────────────────────────
def load_models_and_encoders(model_dir):
    print("[INFO] Loading models...")
    try:
        models = {
            'Linear Regression': joblib.load(os.path.join(model_dir, 'linear_regression_model.pkl')),
            'Random Forest':     joblib.load(os.path.join(model_dir, 'random_forest_model.pkl'))
        }
        encoders = {
            'le_category':  joblib.load(os.path.join(model_dir, 'le_category.pkl')),
            'le_promotion': joblib.load(os.path.join(model_dir, 'le_promotion.pkl'))
        }
        print("[INFO] Models loaded.")
        return models, encoders
    except Exception as e:
        print(f"[ERROR] {e}", file=sys.stderr); sys.exit(1)

# ── Preprocess ─────────────────────────────────────────────────────────────────
def load_and_preprocess(filepath, encoders):
    filepath = os.path.abspath(filepath)
    print(f"[INFO] Reading: {filepath}")
    if not os.path.exists(filepath):
        print(f"[ERROR] File not found: {filepath}", file=sys.stderr); sys.exit(1)
    try:
        df = pd.read_csv(filepath)
    except Exception as e:
        print(f"[ERROR] CSV read failed: {e}", file=sys.stderr); sys.exit(1)

    missing = set(REQUIRED_COLUMNS) - set(df.columns)
    if missing:
        print(f"[ERROR] Missing columns: {missing}", file=sys.stderr); sys.exit(1)

    original = df.copy(deep=True)

    def safe_encode(series, encoder):
        return [encoder.transform([v])[0] if v in encoder.classes_ else 0 for v in series]

    df['Category_encoded']  = safe_encode(df['Category'],  encoders['le_category'])
    df['Promotion_encoded'] = safe_encode(df['Promotion'], encoders['le_promotion'])
    df['Time']  = pd.to_datetime(df['Time'])
    df['Year']  = df['Time'].dt.year
    df['Month'] = df['Time'].dt.month

    # Feature engineering
    # NOTE: Price_x_Promo and Stock_Sales_ratio are intentionally NOT passed to
    # the model below — train_model.py trains on 7 features only. Keeping the
    # feature set here identical to train_model.py prevents a shape mismatch
    # ("X has N features, but model is expecting 7") at prediction time.
    df['Price_x_Promo']     = df['Price ($)'] * df['Promotion_encoded']
    df['Stock_Sales_ratio'] = df['Stock_Level'] / (df['Monthly_Sales'] + 1)

    features = ['Product_ID','Category_encoded','Price ($)','Stock_Level',
                'Promotion_encoded','Year','Month']

    return df[features], df['Monthly_Sales'], original

# ── Suggestion ─────────────────────────────────────────────────────────────────
def get_suggestion(predicted, input_sales, stock_level):
    if input_sales == 0:
        return "No current sales data. Consider market research."
    diff = ((predicted - input_sales) / input_sales) * 100
    if diff > 20:
        return "High demand predicted. Increase stock by 25-30%."
    elif diff > 5:
        return "Positive growth trend. Prepare for 10-15% stock increase."
    elif diff >= -5:
        return "Demand is stable. Maintain current stock levels."
    elif diff >= -20:
        return "Slight decline predicted. Evaluate promotions or bundling."
    else:
        return "Significant demand drop predicted. Consider clearance strategies."

# ── DB Insert ──────────────────────────────────────────────────────────────────
def insert_to_db(all_forecasts, upload_filename, user_id=0):
    conn = cursor = None
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        now = datetime.now()

        cursor.execute("""
            INSERT INTO forecast_runs (user_id, upload_id, upload_filename, model_used, status, created_at)
            VALUES (%s, %s, %s, %s, %s, %s)
        """, (user_id, None, upload_filename, 'Linear Regression & Random Forest', 'completed', now))
        run_id = cursor.lastrowid
        conn.commit()

        for model_name, results in all_forecasts.items():
            if not results: continue
            mae  = results[0]['MAE']
            rmse = results[0]['RMSE']
            r2   = results[0]['R2']

            cursor.execute("""
                INSERT INTO model_metrics (run_id, model_name, mae, rmse, r2_score)
                VALUES (%s, %s, %s, %s, %s)
            """, (run_id, model_name, mae, rmse, r2))

            for rec in results:
                cursor.execute("""
                    INSERT INTO forecast_results
                    (run_id, product_id, product_name, category, input_sales, time_period,
                     price, stock_level, promotion, predicted_demand, confidence_score, suggestion, model_used)
                    VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)
                """, (run_id, rec['Product_ID'], rec['Product_Name'], rec['Category'],
                      rec['Input_Monthly_Sales'], rec['Forecasted_Time'], rec['Price ($)'],
                      rec['Stock_Level'], rec['Promotion'], rec['Predicted_Demand'],
                      round(min(max(r2, 0.0), 1.0), 5), rec['Suggestion'], model_name))

                cursor.execute("""
                    INSERT INTO forecasts
                    (user_id, product_id, product_name, category, monthly_sales, time_period,
                     price, stock_level, promotion, predicted_demand, model_used, mae, rmse, r2_score, created_at)
                    VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)
                """, (user_id, rec['Product_ID'], rec['Product_Name'], rec['Category'],
                      rec['Input_Monthly_Sales'], rec['Forecasted_Time'], rec['Price ($)'],
                      rec['Stock_Level'], rec['Promotion'], rec['Predicted_Demand'],
                      model_name, mae, rmse, r2, now))

        conn.commit()
        print(f"[INFO] DB insert complete. run_id={run_id}")

    except Error as e:
        print(f"[WARNING] DB insert failed (JSON still saved): {e}", file=sys.stderr)
    finally:
        if cursor: cursor.close()
        if conn and conn.is_connected(): conn.close()

# ── Forecast ───────────────────────────────────────────────────────────────────
def generate_forecasts(models, X_user, y_actual, original_data):
    all_forecasts = {}
    for model_name, model in models.items():
        try:
            y_pred = model.predict(X_user)
            if len(y_actual) > 1:
                mae  = float(mean_absolute_error(y_actual, y_pred))
                rmse = float(np.sqrt(mean_squared_error(y_actual, y_pred)))
                r2   = float(r2_score(y_actual, y_pred))
            else:
                mae  = float(abs(y_actual.iloc[0] - y_pred[0]))
                rmse = mae; r2 = 0.0

            results = []
            for i, (idx, row) in enumerate(original_data.iterrows()):
                cur_time      = pd.to_datetime(row['Time'])
                forecast_time = (cur_time + pd.DateOffset(months=1)).strftime('%Y-%m')
                pred          = max(0, int(round(float(y_pred[i]))))
                suggestion    = get_suggestion(pred, int(row['Monthly_Sales']), int(row['Stock_Level']))
                results.append({
                    "Product_ID":          int(row['Product_ID']),
                    "Product_Name":        str(row['Product_Name']),
                    "Category":            str(row['Category']),
                    "Input_Monthly_Sales": int(row['Monthly_Sales']),
                    "Input_Time":          str(row['Time']),
                    "Forecasted_Time":     forecast_time,
                    "Price ($)":           float(row['Price ($)']),
                    "Stock_Level":         int(row['Stock_Level']),
                    "Promotion":           str(row['Promotion']),
                    "Predicted_Demand":    pred,
                    "Suggestion":          suggestion,
                    "Model_Used":          model_name,
                    "MAE":                 round(mae,  4),
                    "RMSE":                round(rmse, 4),
                    "R2":                  round(r2,   4)
                })
            all_forecasts[model_name] = results
            print(f"[INFO] {model_name}: MAE={mae:.2f}, RMSE={rmse:.2f}, R²={r2:.4f}")
        except Exception as e:
            print(f"[ERROR] {model_name} failed: {e}", file=sys.stderr)
            continue

    if not all_forecasts:
        print("[ERROR] All models failed.", file=sys.stderr); sys.exit(1)
    return all_forecasts

# ── Save JSON ──────────────────────────────────────────────────────────────────
def save_json(all_forecasts, output_path):
    try:
        with open(output_path, 'w') as f:
            json.dump({"generated_at": datetime.now().isoformat(),
                       "forecasts": all_forecasts}, f, indent=4)
        print(f"[INFO] JSON saved: {output_path}")
    except Exception as e:
        print(f"[ERROR] JSON save failed: {e}", file=sys.stderr); sys.exit(1)

# ── Main ───────────────────────────────────────────────────────────────────────
def main():
    print("=== Inventory Demand Forecasting ===")
    # user_id is passed in by process_upload.php so forecast_runs/forecasts are
    # tagged to the correct account. Falls back to 0 only if run manually
    # from the command line without an argument.
    user_id = int(sys.argv[1]) if len(sys.argv) > 1 else 0
    models, encoders = load_models_and_encoders(MODEL_DIR)
    X_user, y_actual, original_data = load_and_preprocess(USER_UPLOAD_PATH, encoders)
    all_forecasts = generate_forecasts(models, X_user, y_actual, original_data)
    save_json(all_forecasts, OUTPUT_JSON_PATH)
    insert_to_db(all_forecasts, os.path.basename(USER_UPLOAD_PATH), user_id)
    print("[INFO] Complete.")

if __name__ == "__main__":
    main()