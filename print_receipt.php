<?php
require_once 'config/database.php';

if (!isset($_GET['sale_id'])) {
    header("Location: pos.php");
    exit();
}

$sale_id = $_GET['sale_id'];

// Get sale details
$stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    header("Location: pos.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Receipt</title>
    <style>
        * {
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Courier New', monospace;
            padding: 20px;
            background: #f5f5f5;
        }
        .receipt-container {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            padding: 20px;
        }
        .receipt {
            border: 2px dashed #000;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 14px;
        }
        .items {
            margin: 20px 0;
            border-top: 1px dashed #000;
            border-bottom: 2px solid #000;
            padding: 15px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            font-size: 16px;
        }
        .payment-method {
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            background: #f0f0f0;
            border: 1px dashed #000;
        }
        .payment-method strong {
            font-size: 18px;
        }
        .total-section {
            margin: 20px 0;
            font-size: 20px;
            font-weight: bold;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-top: 2px solid #000;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .buttons {
            text-align: center;
            margin-top: 20px;
        }
        .btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 5px;
        }
        .btn:hover {
            background: #45a049;
        }
        @media print {
            body {
                background: white;
            }
            .buttons {
                display: none;
            }
            .receipt-container {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt">
            <div class="header">
                <h1>SP Spinners ⛽</h1>
                <p>SALES RECEIPT</p>
            </div>

            <div class="info-row">
                <span>Receipt No:</span>
                <span><strong><?php echo str_pad($sale['id'], 6, '0', STR_PAD_LEFT); ?></strong></span>
            </div>
            <div class="info-row">
                <span>Date:</span>
                <span><?php echo date('d/m/Y', strtotime($sale['sale_date'])); ?></span>
            </div>
            <div class="info-row">
                <span>Time:</span>
                <span><?php echo date('H:i:s', strtotime($sale['sale_date'])); ?></span>
            </div>

            <div class="items">
                <div class="item-row">
                    <span>LPG Gas</span>
                </div>
                <div class="item-row">
                    <span><?php echo number_format($sale['kg_sold'], 2); ?> KG x ₦<?php echo number_format($sale['price_per_kg'], 2); ?></span>
                    <span>₦<?php echo number_format($sale['total_amount'], 2); ?></span>
                </div>
            </div>

            <div class="payment-method">
                <p>PAYMENT METHOD</p>
                <strong>
                    <?php 
                    switch($sale['payment_method']) {
                        case 'POS':
                            echo '💳 POS CARD';
                            break;
                        case 'Transfer':
                            echo '📱 BANK TRANSFER';
                            break;
                        case 'Cash':
                        default:
                            echo '💵 CASH';
                            break;
                    }
                    ?>
                </strong>
            </div>

            <div class="total-section">
                <div class="total-row">
                    <span>TOTAL AMOUNT:</span>
                    <span>₦<?php echo number_format($sale['total_amount'], 2); ?></span>
                </div>
            </div>

            <div class="footer">
                <p>================================</p>
                <p>THANK YOU FOR YOUR BUSINESS!</p>
                <p>Please Come Again</p>
                <p>================================</p>
            </div>
        </div>

        <div class="buttons">
            <button onclick="window.print()" class="btn">🖨️ Print Receipt</button>
            <button onclick="window.location.href='pos.php'" class="btn">➕ New Sale</button>
        </div>
    </div>
</body>
</html>
