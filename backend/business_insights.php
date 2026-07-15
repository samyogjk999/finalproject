<?php
// business_insights.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Business Insights | Inventory Demand Forecasting</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap">
    <style>
        :root {
            --primary: #6a1b9a;
            --secondary: #9c27b0;
            --light-purple: #e1bee7;
            --light-bg: #f9f5fd;
            --accent: #ff9800;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            margin: 0;
            padding: 0;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            background-color: white;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-radius: 16px;
        }

        h1, h2, h3 {
            color: var(--primary);
            margin-top: 0;
        }

        h1 {
            font-size: 2.2rem;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            border-bottom: 2px solid var(--light-purple);
            padding-bottom: 15px;
        }

        h1:before {
            content: "📊";
            margin-right: 15px;
        }

        h2 {
            font-size: 1.6rem;
            margin: 35px 0 20px;
            padding-bottom: 10px;
            border-bottom: 1px dashed var(--secondary);
            display: inline-block;
        }

        .section {
            margin-bottom: 40px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.03);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 0.95rem;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
        }

        th, td {
            border: 1px solid #e0e0e0;
            padding: 15px;
            text-align: left;
        }

        th {
            background-color: var(--light-purple);
            color: var(--primary);
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        tr:nth-child(even) {
            background-color: #faf5ff;
        }

        tr:hover {
            background-color: #f3e5f5;
        }

        .highlight-box {
            background-color: #f5effa;
            padding: 25px;
            border-left: 5px solid var(--secondary);
            margin: 25px 0;
            border-radius: 8px;
            position: relative;
            overflow: hidden;
        }

        .highlight-box:before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(156,39,176,0.05) 0%, rgba(255,255,255,0) 70%);
            pointer-events: none;
        }

        .highlight-box h3 {
            color: var(--secondary);
            margin-top: 0;
            display: flex;
            align-items: center;
        }

        .highlight-box h3:before {
            content: "💡";
            margin-right: 10px;
        }

        .strategy-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-top: 3px solid var(--accent);
            transition: transform 0.3s ease;
        }

        .strategy-card:hover {
            transform: translateY(-3px);
        }

        .strategy-card h4 {
            color: var(--primary);
            margin-top: 0;
            display: flex;
            align-items: center;
        }

        .strategy-card h4:before {
            content: "→";
            color: var(--accent);
            margin-right: 10px;
            font-weight: bold;
        }

        .metric-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            border-top: 4px solid var(--secondary);
        }

        .metric-card h4 {
            margin-top: 0;
            color: var(--secondary);
        }

        .challenge-solution {
            background: white;
            border-radius: 10px;
            padding: 0;
            margin: 30px 0;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .challenge-header {
            background: var(--primary);
            color: white;
            padding: 15px 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .challenge-header:before {
            content: "⚠️";
            margin-right: 10px;
        }

        .solution-header {
            background: #4caf50;
            color: white;
            padding: 15px 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .solution-header:before {
            content: "✅";
            margin-right: 10px;
        }

        .challenge-content, .solution-content {
            padding: 20px;
        }

        .solution-content {
            background-color: #f0f9f1;
        }

        .platform-card {
            display: flex;
            align-items: center;
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .platform-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .platform-icon {
            font-size: 1.8rem;
            margin-right: 15px;
            width: 50px;
            text-align: center;
        }

        .platform-info {
            flex: 1;
        }

        .platform-info h4 {
            margin: 0 0 5px 0;
            color: var(--primary);
        }

        .tag {
            display: inline-block;
            background: var(--light-purple);
            color: var(--primary);
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Business Insights Dashboard</h1>

        <div class="section">
            <h2>Non-Seasonal Products: Challenges & Solutions</h2>
            <p>While non-seasonal products sell year-round, they present unique challenges in inventory management, marketing, and demand forecasting. Here's a detailed breakdown:</p>

            <div class="challenge-solution">
                <div class="challenge-header">Common Challenges with Non-Seasonal Products</div>
                <div class="challenge-content">
                    <p><strong>1. Steady but Unpredictable Demand:</strong> While demand exists year-round, it can fluctuate unexpectedly due to external factors.</p>
                    <p><strong>2. Inventory Management Complexity:</strong> Maintaining optimal stock levels without overstocking or stockouts is challenging.</p>
                    <p><strong>3. Marketing Fatigue:</strong> Constant promotion can lead to customer disengagement if not done creatively.</p>
                    <p><strong>4. Price Sensitivity:</strong> Customers often compare prices more carefully for everyday items.</p>
                    <p><strong>5. Competition:</strong> Many competitors offer similar products, making differentiation difficult.</p>
                </div>
                
                <div class="solution-header">Proven Solutions for Success</div>
                <div class="solution-content">
                    <p><strong>1. Demand Forecasting:</strong> Use historical sales data with machine learning to predict demand patterns and optimize inventory.</p>
                    <p><strong>2. Just-in-Time Inventory:</strong> Partner with suppliers for flexible restocking to reduce holding costs.</p>
                    <p><strong>3. Rotating Promotions:</strong> Create themed campaigns (e.g., "Back to School", "Home Organization Week") to maintain interest.</p>
                    <p><strong>4. Bundle Offers:</strong> Combine complementary products to increase perceived value.</p>
                    <p><strong>5. Subscription Models:</strong> Offer auto-replenishment for consumable items to ensure repeat purchases.</p>
                </div>
            </div>

            <div class="highlight-box">
                <h3>Effective Marketing Strategies</h3>
                <div class="strategy-card">
                    <h4>Data-Driven Personalization</h4>
                    <p>Use customer purchase history to send personalized recommendations. Example: "Customers who bought this kitchen knife also purchased these cutting boards."</p>
                </div>
                
                <div class="strategy-card">
                    <h4>Educational Content Marketing</h4>
                    <p>Create tutorials and guides showing multiple uses of your product. Example: "10 Creative Ways to Use Mason Jars in Your Home."</p>
                </div>
                
                <div class="strategy-card">
                    <h4>Loyalty Programs</h4>
                    <p>Implement point-based rewards for purchases, reviews, and referrals to encourage repeat business.</p>
                </div>
            </div>

            <h3>Best Marketing Channels</h3>
            <div class="platform-card">
                <div class="platform-icon">📱</div>
                <div class="platform-info">
                    <h4>Social Media Advertising</h4>
                    <p>Use Facebook/Instagram's detailed targeting to reach specific demographics interested in your product category.</p>
                    <span class="tag">Best for: Brand awareness & retargeting</span>
                </div>
            </div>
            
            <div class="platform-card">
                <div class="platform-icon">✉️</div>
                <div class="platform-info">
                    <h4>Email Marketing</h4>
                    <p>Send personalized product recommendations, restock alerts, and usage tips to engaged subscribers.</p>
                    <span class="tag">Best for: Customer retention</span>
                </div>
            </div>
            
            <div class="platform-card">
                <div class="platform-icon">🔍</div>
                <div class="platform-info">
                    <h4>Search Engine Marketing</h4>
                    <p>Bid on commercial intent keywords like "best kitchen knives 2023" to capture ready-to-buy customers.</p>
                    <span class="tag">Best for: High-intent buyers</span>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Forecast Accuracy Metrics Explained</h2>
            <p>Understanding these metrics helps improve your inventory planning and business decisions:</p>
            
            <div class="metric-grid">
                <div class="metric-card">
                    <h4>MAE (Mean Absolute Error)</h4>
                    <p><strong>What it means:</strong> The average difference between predicted and actual sales.</p>
                    <p><strong>Example:</strong> MAE of 5 means your forecast is typically off by 5 units.</p>
                    <p><strong>Action:</strong> Lower is better. If MAE is high, check for outliers or model improvements.</p>
                </div>
                
                <div class="metric-card">
                    <h4>RMSE (Root Mean Squared Error)</h4>
                    <p><strong>What it means:</strong> Similar to MAE but penalizes larger errors more severely.</p>
                    <p><strong>Example:</strong> RMSE of 8 indicates some significant over/under-predictions.</p>
                    <p><strong>Action:</strong> Compare with MAE - big difference means inconsistent predictions.</p>
                </div>
                
                <div class="metric-card">
                    <h4>R² (R-Squared)</h4>
                    <p><strong>What it means:</strong> How well your model explains sales variations (0-1 scale).</p>
                    <p><strong>Example:</strong> 0.90 means 90% of demand fluctuations are predicted by the model.</p>
                    <p><strong>Action:</strong> Aim for >0.8. Below 0.6 suggests model needs refinement.</p>
                </div>
            </div>
            
            <div class="highlight-box">
                <h3>Interpreting Your Results</h3>
                <p><strong>Good Forecast:</strong> MAE/RMSE under 10% of average sales volume, R² > 0.85</p>
                <p><strong>Needs Improvement:</strong> MAE/RMSE over 20% of average sales, R² < 0.60</p>
                <p><strong>Critical Issue:</strong> MAE/RMSE over 30%, R² < 0.40 (consider different model or more data)</p>
            </div>
        </div>
    </div>
</body>
</html>