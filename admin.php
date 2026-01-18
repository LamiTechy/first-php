<?php
require_once 'config/database.php';

// Get current inventory
$stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
$inventory = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle adding new gas stock
if (isset($_POST['add_gas'])) {
    $kg_added = $_POST['kg_added'];
    $price_per_kg = $_POST['price_per_kg'];
    
    // Update inventory
    $stmt = $pdo->prepare("UPDATE gas_inventory SET total_kg = total_kg + ?, price_per_kg = ? WHERE id = 1");
    $stmt->execute([$kg_added, $price_per_kg]);
    
    // Record restock
    $stmt = $pdo->prepare("INSERT INTO gas_restocks (kg_added, price_per_kg) VALUES (?, ?)");
    $stmt->execute([$kg_added, $price_per_kg]);
    
    $message = "Gas added successfully!";
    
    // Refresh inventory
    $stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
    $inventory = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle updating price only
if (isset($_POST['update_price'])) {
    $price_per_kg = $_POST['new_price'];
    
    $stmt = $pdo->prepare("UPDATE gas_inventory SET price_per_kg = ? WHERE id = 1");
    $stmt->execute([$price_per_kg]);
    
    $message = "Price updated successfully!";
    
    // Refresh inventory
    $stmt = $pdo->query("SELECT * FROM gas_inventory WHERE id = 1");
    $inventory = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get restock history
$restocks = $pdo->query("SELECT * FROM gas_restocks ORDER BY restock_date DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Gas Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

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
        nav { background: #333; padding: 15px; margin: -30px -30px 30px -30px; border-radius: 10px 10px 0 0; }
        nav a { color: white; text-decoration: none; padding: 10px 20px; margin-right: 10px; background: #555; border-radius: 5px; display: inline-block; }
        nav a:hover { background: #777; }
        .inventory-box { background: #4CAF50; color: white; padding: 30px; border-radius: 10px; margin-bottom: 30px; text-align: center; }
        .inventory-box h2 { font-size: 48px; margin: 10px 0; }
        .form-section { background: #f9f9f9; padding: 25px; border-radius: 10px; margin-bottom: 30px; }
        .form-section h3 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .btn { background: #4CAF50; color: white; border: none; padding: 12px 30px; border-radius: 5px; cursor: pointer; font-size: 16px; width: 100%; }
        .btn:hover { background: #45a049; }
        .btn-blue { background: #2196F3; }
        .btn-blue:hover { background: #0b7dda; }
        .message { background: #4CAF50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #333; color: white; }
        tr:hover { background: #f5f5f5; }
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

        <h1>⛽ Admin - Gas Management</h1>
        
        <?php if (isset($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="inventory-box">
            <h3>Current Gas Stock</h3>
            <h2><?php echo number_format($inventory['total_kg'], 2); ?> KG</h2>
            <p style="font-size: 20px; margin-top: 10px;">Current Price: ₦<?php echo number_format($inventory['price_per_kg'], 2); ?> per KG</p>
        </div>

        <div class="form-section">
            <h3>📦 Add New Gas Stock</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Kilograms to Add:</label>
                    <input type="number" step="0.01" name="kg_added" placeholder="e.g. 500" required>
                </div>
                <div class="form-group">
                    <label>Price per KG (₦):</label>
                    <input type="number" step="0.01" name="price_per_kg" value="<?php echo $inventory['price_per_kg']; ?>" required>
                </div>
                <button type="submit" name="add_gas" class="btn">Add Gas Stock</button>
            </form>
        </div>

        <div class="form-section">
            <h3>💰 Update Gas Price</h3>
            <form method="POST">
                <div class="form-group">
                    <label>New Price per KG (₦):</label>
                    <input type="number" step="0.01" name="new_price" value="<?php echo $inventory['price_per_kg']; ?>" required>
                </div>
                <button type="submit" name="update_price" class="btn btn-blue">Update Price</button>
            </form>
        </div>

        <h3>📋 Recent Restocks</h3>
        <table>
            <thead>
                <tr><th>Date</th><th>KG Added</th><th>Price per KG</th></tr>
            </thead>
            <tbody>
                <?php foreach ($restocks as $restock): ?>
                <tr>
                    <td><?php echo date('d/m/Y H:i', strtotime($restock['restock_date'])); ?></td>
                    <td><?php echo number_format($restock['kg_added'], 2); ?> KG</td>
                    <td>₦<?php echo number_format($restock['price_per_kg'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
