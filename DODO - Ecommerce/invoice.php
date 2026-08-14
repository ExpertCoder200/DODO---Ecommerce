<?php
// invoice.php
session_start();
require_once 'db.php';

$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch Order
$stmt = $pdo->prepare("SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Invoice not found.");
}

// Fetch Order Items
$itemStmt = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?= $order['id'] ?> - DoDo</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; }
        .invoice-box { border: 1px solid #eee; padding: 30px; max-width: 800px; margin: auto; }
        table { width: 100%; text-align: left; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body onload="window.print()">
    <div class="invoice-box">
        <h2>DoDo E-Commerce Invoice</h2>
        <p><strong>Tracking Code:</strong> <?= $order['tracking_code'] ?></p>
        <p><strong>Customer:</strong> <?= htmlspecialchars($order['name']) ?> (<?= htmlspecialchars($order['email']) ?>)</p>
        <p><strong>Date:</strong> <?= $order['created_at'] ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <h3>Total Amount: $<?= number_format($order['total_amount'], 2) ?></h3>
    </div>
</body>
</html>