<?php
require_once 'config/database.php';

// Get today's date
$today = date('Y-m-d');

// Get today's sales
$stmt = $pdo->prepare("SELECT * FROM sales WHERE DATE(sale_date) = ? ORDER BY sale_date DESC");
$stmt->execute([$today]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_kg_sold = 0;
$total_revenue = 0;
$total_transactions = count($sales);

// Payment method breakdown
$payment_breakdown = [
    'POS' => ['count' => 0, 'amount' => 0],
    'Cash' => ['count' => 0, 'amount' => 0],
    'Transfer' => ['count' => 0, 'amount' => 0]
];

foreach ($sales as $sale) {
    $total_kg_sold += $sale['kg_sold'];
    $total_revenue += $sale['total_amount'];
    
    // Track payment methods
    $payment_breakdown[$sale['payment_method']]['count']++;
    $payment_breakdown[$sale['payment_method']]['amount'] += $sale['total_amount'];
}

// Get current inventory
$stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
$inventory = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Daily Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        nav {
            background: #333;
            padding: 15px;
            margin: -30px -30px 30px -30px;
            border-radius: 10px 10px 0 0;
        }
        nav a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            margin-right: 10px;
            background: #555;
            border-radius: 5px;
            display: inline-block;
        }
        nav a:hover {
            background: #777;
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-box {
            padding: 25px;
            border-radius: 10px;
            color: white;
            text-align: center;
        }
        .summary-box.green {
            background: #4CAF50;
        }
        .summary-box.blue {
            background: #2196F3;
        }
        .summary-box.orange {
            background: #FF9800;
        }
        .summary-box h3 {
            font-size: 36px;
            margin: 10px 0;
        }
        .summary-box p {
            font-size: 16px;
        }
        .payment-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .payment-section h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .payment-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border-left: 5px solid #4CAF50;
        }
        .payment-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .payment-card .amount {
            font-size: 24px;
            font-weight: bold;
            color: #4CAF50;
            margin-bottom: 5px;
        }
        .payment-card .count {
            color: #999;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #333;
            color: white;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .no-sales {
            text-align: center;
            padding: 40px;
            color: #999;
            font-size: 18px;
        }
        .btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #45a049;
        }
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-pos {
            background: #2196F3;
            color: white;
        }
        .badge-cash {
            background: #4CAF50;
            color: white;
        }
        .badge-transfer {
            background: #FF9800;
            color: white;
        }
        @media print {
            nav, .btn {
                display: none;
            }
        }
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

        <h1>📊 Daily Sales Report - <?php echo date('d/m/Y'); ?></h1>

        <!-- Summary -->
        <div class="summary">
            <div class="summary-box green">
                <p>Total Revenue</p>
                <h3>₦<?php echo number_format($total_revenue, 2); ?></h3>
            </div>
            <div class="summary-box blue">
                <p>Gas Sold</p>
                <h3><?php echo number_format($total_kg_sold, 2); ?> KG</h3>
            </div>
            <div class="summary-box orange">
                <p>Transactions</p>
                <h3><?php echo $total_transactions; ?></h3>
            </div>
        </div>

        <!-- Payment Method Breakdown -->
        <div class="payment-section">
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

        <!-- Current Stock -->
        <div class="summary-box green" style="margin-bottom: 30px;">
            <p>Remaining Stock</p>
            <h3><?php echo number_format($inventory['total_kg'], 2); ?> KG</h3>
            <p>Current Price: ₦<?php echo number_format($inventory['price_per_kg'], 2); ?> per KG</p>
        </div>

        <!-- Sales Details -->
        <h2>Transaction Details</h2>
        
        <?php if ($total_transactions > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Receipt No.</th>
                    <th>Time</th>
                    <th>KG Sold</th>
                    <th>Payment</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><?php echo str_pad($sale['id'], 6, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo date('H:i:s', strtotime($sale['sale_date'])); ?></td>
                    <td><?php echo number_format($sale['kg_sold'], 2); ?> KG</td>
                    <td>
                        <?php 
                        $badge_class = 'badge-' . strtolower($sale['payment_method']);
                        echo '<span class="badge ' . $badge_class . '">' . $sale['payment_method'] . '</span>';
                        ?>
                    </td>
                    <td>₦<?php echo number_format($sale['total_amount'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-sales">
            <p>No sales recorded today</p>
        </div>
        <?php endif; ?>

        <center>
            <button onclick="window.print()" class="btn">🖨️ Print Report</button>
        </center>
    </div>
</body>
</html>
