<?php
require_once 'config/database.php';
session_start();

// Get current inventory
$stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
$inventory = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle sale
if (isset($_POST['make_sale'])) {
    $kg_sold = $_POST['kg_sold'];
    $payment_method = $_POST['payment_method'];
    $price_per_kg = $inventory['price_per_kg'];
    
    // Check if enough gas available
    if ($kg_sold <= $inventory['total_kg']) {
        $total_amount = $kg_sold * $price_per_kg;
        
        // Record sale with payment method
        $stmt = $pdo->prepare("INSERT INTO sales (kg_sold, price_per_kg, total_amount, payment_method) VALUES (?, ?, ?, ?)");
        $stmt->execute([$kg_sold, $price_per_kg, $total_amount, $payment_method]);
        $sale_id = $pdo->lastInsertId();
        
        // Update inventory
        $stmt = $pdo->prepare("UPDATE gas_inventory SET total_kg = total_kg - ? WHERE id = 1");
        $stmt->execute([$kg_sold]);
        
        // Redirect to receipt
        header("Location: print_receipt.php?sale_id=" . $sale_id);
        exit();
    } else {
        $error = "Not enough gas in stock! Available: " . number_format($inventory['total_kg'], 2) . " KG";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Point of Sale</title>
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
            max-width: 700px;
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
        .stock-info {
            background: #4CAF50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .stock-info h2 {
            font-size: 36px;
            margin: 10px 0;
        }
        .form-section {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 18px;
            color: #333;
        }
        input, select {
            width: 100%;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 20px;
            text-align: center;
        }
        input:focus, select:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .payment-option {
            position: relative;
        }
        .payment-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        .payment-option label {
            display: block;
            padding: 20px;
            background: white;
            border: 3px solid #ddd;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 16px;
        }
        .payment-option input[type="radio"]:checked + label {
            background: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }
        .payment-option label:hover {
            border-color: #4CAF50;
        }
        .calculation {
            background: white;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border: 2px solid #4CAF50;
        }
        .calculation div {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 18px;
        }
        .total {
            border-top: 2px solid #333;
            margin-top: 10px;
            padding-top: 10px;
            font-weight: bold;
            font-size: 24px;
            color: #4CAF50;
        }
        .btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 18px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 20px;
            font-weight: bold;
            width: 100%;
        }
        .btn:hover {
            background: #45a049;
        }
        .error {
            background: #f44336;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
    <script>
        function calculateTotal() {
            var kg = document.getElementById('kg_sold').value;
            var pricePerKg = <?php echo $inventory['price_per_kg']; ?>;
            var total = kg * pricePerKg;
            
            document.getElementById('show_kg').textContent = kg || '0';
            document.getElementById('show_price').textContent = pricePerKg.toFixed(2);
            document.getElementById('show_total').textContent = total.toFixed(2);
        }
    </script>
</head>
<body>
    <div class="container">
        <nav>
            <a href="admin.php">Admin Panel</a>
            <a href="pos.php">Point of Sale</a>
            <a href="daily_report.php">Daily Report</a>
            <a href="monthly_report.php">Monthly Report</a>
        </nav>

        <h1>SP Spinners ⛽ Gas Sale</h1>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Stock Info -->
        <div class="stock-info">
            <p>Available Stock</p>
            <h2><?php echo number_format($inventory['total_kg'], 2); ?> KG</h2>
            <p style="font-size: 18px; margin-top: 10px;">
                ₦<?php echo number_format($inventory['price_per_kg'], 2); ?> per KG
            </p>
        </div>

        <!-- Sale Form -->
        <div class="form-section">
            <form method="POST">
                <div class="form-group">
                    <label>Enter Kilograms:</label>
                    <input type="number" 
                           step="0.01" 
                           name="kg_sold" 
                           id="kg_sold"
                           placeholder="0.00" 
                           onkeyup="calculateTotal()" 
                           onchange="calculateTotal()"
                           max="<?php echo $inventory['total_kg']; ?>"
                           required 
                           autofocus>
                </div>

                <div class="form-group">
                    <label>Payment Method:</label>
                    <div class="payment-methods">
                        <div class="payment-option">
                            <input type="radio" id="pos" name="payment_method" value="POS" required>
                            <label for="pos">💳<br>POS</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="cash" name="payment_method" value="Cash" checked>
                            <label for="cash">💵<br>Cash</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="transfer" name="payment_method" value="Transfer">
                            <label for="transfer">📱<br>Transfer</label>
                        </div>
                    </div>
                </div>

                <div class="calculation">
                    <div>
                        <span>Kilograms:</span>
                        <span id="show_kg">0</span>
                    </div>
                    <div>
                        <span>Price per KG:</span>
                        <span>₦<span id="show_price"><?php echo number_format($inventory['price_per_kg'], 2); ?></span></span>
                    </div>
                    <div class="total">
                        <span>TOTAL:</span>
                        <span>₦<span id="show_total">0.00</span></span>
                    </div>
                </div>

                <button type="submit" name="make_sale" class="btn">🛒 Complete Sale</button>
            </form>
        </div>
    </div>
</body>
</html>
