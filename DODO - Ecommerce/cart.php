<?php
// cart.php
session_start();
require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $productId = (int)$_POST['product_id'];
    $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
    header("Location: cart.php");
    exit();
}

// Fetch Cart Products
$cartProducts = [];
$totalPrice = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
    $cartProducts = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html>
<head><title>Shopping Cart - DoDo</title></head>
<body>
    <h2>Your Cart</h2>
    <?php if (empty($cartProducts)): ?>
        <p>Cart is empty. <a href="product.php">Shop Now</a></p>
    <?php else: ?>
        <ul>
        <?php foreach ($cartProducts as $p): 
            $qty = $_SESSION['cart'][$p['id']];
            $subtotal = $p['price'] * $qty;
            $totalPrice += $subtotal;
        ?>
            <li><?= htmlspecialchars($p['name']) ?> - $<?= $p['price'] ?> x <?= $qty ?> = $<?= number_format($subtotal, 2) ?></li>
        <?php endforeach; ?>
        </ul>
        <h3>Total: $<?= number_format($totalPrice, 2) ?></h3>
        <a href="checkout.php"><button>Proceed to Checkout</button></a>
    <?php endif; ?>
</body>
</html>