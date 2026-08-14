<?php
// checkout.php
session_start();
require_once 'db.php';
require_once 'auth.php';

requireRole('customer');

// Handle Buy Now or Regular Cart Checkout
$cart = $_SESSION['cart'] ?? [];
if (isset($_POST['direct_product_id'])) {
    $cart = [(int)$_POST['direct_product_id'] => 1];
}

if (empty($cart)) {
    die("Your cart is empty.");
}

// Compute total
$ids = implode(',', array_keys($cart));
$stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
$products = $stmt->fetchAll();

$totalAmount = 0;
foreach ($products as $p) {
    $totalAmount += $p['price'] * $cart[$p['id']];
}

// Process Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $trackingCode = 'DODO-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    
    $pdo->beginTransaction();
    try {
        // Create Order record
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, tracking_code, total_amount, status, payment_status) VALUES (?, ?, ?, 'processing', 'paid')");
        $stmt->execute([$_SESSION['user_id'], $trackingCode, $totalAmount]);
        $orderId = $pdo->lastInsertId();

        // Create Order Items records
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($products as $p) {
            $itemStmt->execute([$orderId, $p['id'], $cart[$p['id']], $p['price']]);
        }

        $pdo->commit();
        
        // Clear Cart
        unset($_SESSION['cart']);
        
        header("Location: order_success.php?tracking=$trackingCode&order_id=$orderId");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Order creation failed: " . $e->getMessage());
    }
}
?>

<h2>Checkout</h2>
<p>Total to Pay: <strong>$<?= number_format($totalAmount, 2) ?></strong></p>
<form method="POST">
    <input type="hidden" name="confirm_order" value="1">
    <button type="submit">Pay with Gateway & Place Order</button>
</form>