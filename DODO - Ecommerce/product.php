<?php
// product.php
session_start();
require_once 'db.php';

$stmt = $pdo->query("SELECT * FROM products");
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>DoDo Store</title>
</head>
<body>
    <h1>DoDo E-Commerce Store</h1>
    <a href="cart.php">View Cart (<?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?>)</a>
    <hr>
    
    <div style="display: flex; gap: 20px;">
    <?php foreach ($products as $p): ?>
        <div style="border:1px solid #ccc; padding: 15px; width: 200px;">
            <h3><?= htmlspecialchars($p['name']) ?></h3>
            <p><?= htmlspecialchars($p['description']) ?></p>
            <p><strong>$<?= number_format($p['price'], 2) ?></strong></p>
            
            <!-- Add to Cart -->
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="action" value="add">
                <button type="submit">Add to Cart</button>
            </form>
            
            <!-- Buy Now -->
            <form action="checkout.php" method="POST" style="margin-top:5px;">
                <input type="hidden" name="direct_product_id" value="<?= $p['id'] ?>">
                <button type="submit" style="background:green; color:white;">Buy Now</button>
            </form>
        </div>
    <?php endforeach; ?>
    </div>
</body>
</html>