<?php
// track.php
require_once 'db.php';

$order = null;
if (isset($_GET['code'])) {
    $trackingCode = trim($_GET['code']);
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE tracking_code = ?");
    $stmt->execute([$trackingCode]);
    $order = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head><title>Order Tracking - DoDo</title></head>
<body>
    <h2>Track Your Order</h2>
    <form method="GET">
        <input type="text" name="code" placeholder="Enter Tracking Code (e.g. DODO-A1B2C3D4)" required>
        <button type="submit">Track</button>
    </form>

    <?php if ($order): ?>
        <h3>Order Status: <span style="color:blue;"><?= strtoupper($order['status']) ?></span></h3>
        <p>Tracking Code: <?= htmlspecialchars($order['tracking_code']) ?></p>
        <p>Payment Status: <?= ucfirst($order['payment_status']) ?></p>
        <p>Order Date: <?= $order['created_at'] ?></p>
        <a href="invoice.php?order_id=<?= $order['id'] ?>" target="_blank">Download Invoice</a>
    <?php elseif (isset($_GET['code'])): ?>
        <p style="color:red;">No order found with that tracking code.</p>
    <?php endif; ?>
</body>
</html>