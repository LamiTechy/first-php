<?php
require_once 'config/database.php';

$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

$stmt = $pdo->prepare("SELECT * FROM sales WHERE MONTH(sale_date) = ? AND YEAR(sale_date) = ? ORDER BY sale_date DESC");
$stmt->execute([$selected_month, $selected_year]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_kg_sold = 0;
$total_revenue = 0;
$total_transactions = count($sales);

$payment_breakdown = ['POS' => ['count' => 0, 'amount' => 0], 'Cash' => ['count' => 0, 'amount' => 0], 'Transfer' => ['count' => 0, 'amount' => 0]];

foreach ($sales as $sale) {
    $total_kg_sold += $sale['kg_sold'];
    $total_revenue += $sale['total_amount'];
    $payment_breakdown[$sale['payment_method']]['count']++;
    $payment_breakdown[$sale['payment_method']]['amount'] += $sale['total_amount'];
}

$stmt = $pdo->prepare("SELECT DATE(sale_date) as sale_day, COUNT(*) as transactions, SUM(kg_sold) as kg_sold, SUM(total_amount) as revenue FROM sales WHERE MONTH(sale_date) = ? AND YEAR(sale_date) = ? GROUP BY DATE(sale_date) ORDER BY sale_day DESC");
$stmt->execute([$selected_month, $selected_year]);
$daily_breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM gas_restocks WHERE MONTH(restock_date) = ? AND YEAR(restock_date) = ? ORDER BY restock_date DESC");
$stmt->execute([$selected_month, $selected_year]);
$restocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_gas_added = 0;
foreach ($restocks as $restock) $total_gas_added += $restock['kg_added'];

$stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
$inventory = $stmt->fetch(PDO::FETCH_ASSOC);

$month_name = date('F Y', mktime(0, 0, 0, $selected_month, 1, $selected_year));
$avg_per_transaction = $total_transactions > 0 ? $total_revenue / $total_transactions : 0;
$avg_kg_per_transaction = $total_transactions > 0 ? $total_kg_sold / $total_transactions : 0;

$best_day = ['revenue' => 0];
foreach ($daily_breakdown as $day) {
    if ($day['revenue'] > $best_day['revenue']) $best_day = $day;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Monthly Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1, h2 { color: #333; text-align: center; margin-bottom: 20px; }
        nav { background: #333; padding: 15px; margin: -30px -30px 30px -30px; border-radius: 10px 10px 0 0; }
        nav a { color: white; text-decoration: none; padding: 10px 20px; margin-right: 10px; background: #555; border-radius: 5px; display: inline-block; }
        nav a:hover { background: #777; }
        .month-selector { background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 30px; text-align: center; }
        .month-selector select { padding: 10px 20px; font-size: 16px; border: 2px solid #ddd; border-radius: 5px; margin: 0 5px; }
        .month-selector button { padding: 10px 30px; font-size: 16px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px; }
        .month-selector button:hover { background: #45a049; }
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-box { padding: 25px; border-radius: 10px; color: white; text-align: center; }
        .summary-box.green { background: #4CAF50; }
        .summary-box.blue { background: #2196F3; }
        .summary-box.orange { background: #FF9800; }
        .summary-box.purple { background: #9C27B0; }
        .summary-box.teal { background: #009688; }
        .summary-box h3 { font-size: 32px; margin: 10px 0; }
        .summary-box p { font-size: 14px; }
        .section { margin-bottom: 40px; }
        .section h2 { color: #333; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #4CAF50; text-align: left; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #333; color: white; }
        tr:hover { background: #f5f5f5; }
        .no-data { text-align: center; padding: 40px; color: #999; font-size: 18px; }
        .btn { background: #4CAF50; color: white; border: none; padding: 12px 25px; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 20px; }
        .btn:hover { background: #45a049; }
        .comparison { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .comparison-box { background: #f9f9f9; padding: 20px; border-radius: 10px; border-left: 5px solid #4CAF50; }
        .comparison-box h3 { color: #333; margin-bottom: 10px; }
        .comparison-box .value { font-size: 24px; font-weight: bold; color: #4CAF50; margin: 10px 0; }
        .payment-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .payment-card { background: white; padding: 20px; border-radius: 8px; border-left: 5px solid #4CAF50; }
        .payment-card h3 { color: #666; font-size: 14px; margin-bottom: 10px; }
        .payment-card .amount { font-size: 24px; font-weight: bold; color: #4CAF50; margin-bottom: 5px; }
        .payment-card .count { color: #999; font-size: 14px; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 5px; font-size: 12px; font-weight: bold; }
        .badge-pos { background: #2196F3; color: white; }
        .badge-cash { background: #4CAF50; color: white; }
        .badge-transfer { background: #FF9800; color: white; }
        @media print { nav, .month-selector, .btn { display: none; } }
        @media (max-width: 768px) { .comparison { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <a href="admin.php">Admin Panel</a>
            <a href="pos.php">Point of Sale</a>
            <a href="daily_report.php">Daily Report</a>
            <a href="monthly_report.php">Monthly Report</a>
        </nav>
        <h1>📅 Monthly Sales Report</h1>
        <div class="month-selector">
            <form method="GET">
                <label style="font-weight: bold; margin-right: 10px;">Select Month:</label>
                <select name="month">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo str_pad($m, 2, '0', STR_PAD_LEFT); ?>" <?php echo $m == $selected_month ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <select name="year">
                    <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $y == $selected_year ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit">View Report</button>
            </form>
        </div>
        <h2 style="color: #4CAF50; margin-bottom: 30px;">Report for <?php echo $month_name; ?></h2>
        <div class="summary">
            <div class="summary-box green"><p>Total Revenue</p><h3>₦<?php echo number_format($total_revenue, 2); ?></h3></div>
            <div class="summary-box blue"><p>Gas Sold</p><h3><?php echo number_format($total_kg_sold, 2); ?> KG</h3></div>
            <div class="summary-box orange"><p>Total Transactions</p><h3><?php echo $total_transactions; ?></h3></div>
            <div class="summary-box purple"><p>Gas Added</p><h3><?php echo number_format($total_gas_added, 2); ?> KG</h3></div>
            <div class="summary-box teal"><p>Current Stock</p><h3><?php echo number_format($inventory['total_kg'], 2); ?> KG</h3></div>
        </div>
        
        <div class="section">
            <h2>💳 Payment Method Breakdown</h2>
            <div class="payment-grid">
                <div class="payment-card" style="border-left-color: #2196F3;">
                    <h3>💳 POS</h3>
                    <div class="amount">₦<?php echo number_format($payment_breakdown['POS']['amount'], 2); ?></div>
                    <div class="count"><?php echo $payment_breakdown['POS']['count']; ?> transactions</div>
                </div>
                <div class="payment-card" style="border-left-color: #4CAF50;">
                    <h3>💵 Cash</h3>
                    <div class="amount">₦<?php echo number_format($payment_breakdown['Cash']['amount'], 2); ?></div>
                    <div class="count"><?php echo $payment_breakdown['Cash']['count']; ?> transactions</div>
                </div>
                <div class="payment-card" style="border-left-color: #FF9800;">
                    <h3>📱 Transfer</h3>
                    <div class="amount">₦<?php echo number_format($payment_breakdown['Transfer']['amount'], 2); ?></div>
                    <div class="count"><?php echo $payment_breakdown['Transfer']['count']; ?> transactions</div>
                </div>
            </div>
        </div>

        <div class="comparison">
            <div class="comparison-box">
                <h3>📊 Average per Transaction</h3>
                <div class="value">₦<?php echo number_format($avg_per_transaction, 2); ?></div>
                <p><?php echo number_format($avg_kg_per_transaction, 2); ?> KG per sale</p>
            </div>
            <div class="comparison-box">
                <h3>⭐ Best Sales Day</h3>
                <?php if (isset($best_day['sale_day'])): ?>
                    <div class="value">₦<?php echo number_format($best_day['revenue'], 2); ?></div>
                    <p><?php echo date('l, F d', strtotime($best_day['sale_day'])); ?></p>
                    <p><?php echo $best_day['transactions']; ?> transactions - <?php echo number_format($best_day['kg_sold'], 2); ?> KG</p>
                <?php else: ?>
                    <p>No sales data</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section">
            <h2>📈 Daily Sales Breakdown</h2>
            <?php if (count($daily_breakdown) > 0): ?>
            <table>
                <thead><tr><th>Date</th><th>Day</th><th>Transactions</th><th>KG Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php foreach ($daily_breakdown as $day): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($day['sale_day'])); ?></td>
                        <td><?php echo date('l', strtotime($day['sale_day'])); ?></td>
                        <td><?php echo $day['transactions']; ?></td>
                        <td><?php echo number_format($day['kg_sold'], 2); ?> KG</td>
                        <td>₦<?php echo number_format($day['revenue'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; background: #f0f0f0;">
                        <td colspan="2">TOTAL</td>
                        <td><?php echo $total_transactions; ?></td>
                        <td><?php echo number_format($total_kg_sold, 2); ?> KG</td>
                        <td>₦<?php echo number_format($total_revenue, 2); ?></td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
            <div class="no-data">No sales recorded for this month</div>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>📦 Gas Restocks This Month</h2>
            <?php if (count($restocks) > 0): 
                $total_restock_cost = 0; ?>
            <table>
                <thead><tr><th>Date</th><th>KG Added</th><th>Price per KG</th><th>Total Cost</th></tr></thead>
                <tbody>
                    <?php foreach ($restocks as $restock): 
                        $cost = $restock['kg_added'] * $restock['price_per_kg'];
                        $total_restock_cost += $cost; ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($restock['restock_date'])); ?></td>
                        <td><?php echo number_format($restock['kg_added'], 2); ?> KG</td>
                        <td>₦<?php echo number_format($restock['price_per_kg'], 2); ?></td>
                        <td>₦<?php echo number_format($cost, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; background: #f0f0f0;">
                        <td>TOTAL</td><td><?php echo number_format($total_gas_added, 2); ?> KG</td><td></td>
                        <td>₦<?php echo number_format($total_restock_cost, 2); ?></td>
                    </tr>
                </tfoot>
            </table>
            <?php if ($total_restock_cost > 0): ?>
            <div style="margin-top: 30px;">
                <h2>💰 Profit Analysis</h2>
                <div class="comparison">
                    <div class="comparison-box"><h3>Total Revenue</h3><div class="value">₦<?php echo number_format($total_revenue, 2); ?></div></div>
                    <div class="comparison-box"><h3>Total Cost (Restocks)</h3><div class="value" style="color: #f44336;">₦<?php echo number_format($total_restock_cost, 2); ?></div></div>
                </div>
                <div class="comparison-box" style="border-left-color: #4CAF50; margin-top: 20px;">
                    <h3>Estimated Gross Profit</h3>
                    <div class="value" style="font-size: 36px;">₦<?php echo number_format($total_revenue - $total_restock_cost, 2); ?></div>
                    <p style="color: #666; margin-top: 10px;">Profit Margin: <?php echo $total_revenue > 0 ? number_format((($total_revenue - $total_restock_cost) / $total_revenue) * 100, 1) : 0; ?>%</p>
                </div>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="no-data">No restocks recorded for this month</div>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>📋 All Transactions</h2>
            <?php if ($total_transactions > 0): ?>
            <table>
                <thead><tr><th>Receipt No.</th><th>Date</th><th>Time</th><th>KG Sold</th><th>Payment</th><th>Amount</th></tr></thead>
                <tbody>
                    <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?php echo str_pad($sale['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($sale['sale_date'])); ?></td>
                        <td><?php echo date('H:i:s', strtotime($sale['sale_date'])); ?></td>
                        <td><?php echo number_format($sale['kg_sold'], 2); ?> KG</td>
                        <td><span class="badge badge-<?php echo strtolower($sale['payment_method']); ?>"><?php echo $sale['payment_method']; ?></span></td>
                        <td>₦<?php echo number_format($sale['total_amount'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">No transactions for this month</div>
            <?php endif; ?>
        </div>
        <center><button onclick="window.print()" class="btn">🖨️ Print Report</button></center>
    </div>
</body>
</html>
