<?php
// admin_dashboard.php
session_start();
require_once 'db.php';
require_once 'auth.php';

// Access Control - Admins Only
requireRole('admin');

$message = '';
$error = '';

// --- ACTION 1: Add New Product ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $imageUrl = trim($_POST['image_url']);

    if (!empty($name) && $price > 0) {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $description, $price, $stock, $imageUrl])) {
            $message = "Product '$name' added successfully!";
        } else {
            $error = "Failed to add product.";
        }
    } else {
        $error = "Product name and positive price are required.";
    }
}

// --- ACTION 2: Update Order Tracking Status ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['status'];
    
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($newStatus, $allowedStatuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$newStatus, $orderId])) {
            $message = "Order #$orderId status updated to '" . strtoupper($newStatus) . "'.";
        } else {
            $error = "Failed to update order status.";
        }
    } else {
        $error = "Invalid order status.";
    }
}

// --- FETCH DASHBOARD DATA ---
// Metric Counters
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE payment_status = 'paid'")->fetchColumn() ?? 0;
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Products List
$productsStmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $productsStmt->fetchAll();

// Orders List with Customer Info
$ordersStmt = $pdo->query("SELECT o.*, u.name as customer_name, u.email as customer_email 
                          FROM orders o 
                          JOIN users u ON o.user_id = u.id 
                          ORDER BY o.id DESC");
$orders = $ordersStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DoDo Admin Dashboard</title>
    <style>
        :root {
            --sidebar-width: 240px;
            --primary: #2c3e50;
            --accent: #27ae60;
            --bg: #f8f9fa;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            background-color: var(--bg);
            color: #333;
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            padding: 20px;
            box-sizing: border-box;
        }
        .sidebar h2 { margin-top: 0; color: #ecf0f1; border-bottom: 1px solid #34495e; padding-bottom: 10px; }
        .sidebar ul { list-style: none; padding: 0; margin-top: 20px; }
        .sidebar ul li { margin-bottom: 15px; }
        .sidebar ul li a { color: #bdc3c7; text-decoration: none; font-size: 16px; display: block; }
        .sidebar ul li a:hover { color: #fff; }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
        }
        .card h3 { margin: 0 0 10px 0; font-size: 14px; color: #7f8c8d; text-transform: uppercase; }
        .card .value { font-size: 24px; font-weight: bold; color: var(--primary); }

        /* Tables & Forms */
        .section-box {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .section-header h2 { margin: 0; }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; }
        th { background-color: #f4f6f7; color: #2c3e50; font-weight: 600; }
        
        /* Form Inputs */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        /* Buttons & Badges */
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-success { background: var(--accent); color: white; }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { background: #ffeaa7; color: #d63031; }
        .status-processing { background: #81ecec; color: #00cec9; }
        .status-shipped { background: #74b9ff; color: #0984e3; }
        .status-delivered { background: #55efc4; color: #00b894; }
        .status-cancelled { background: #ff7675; color: #d63031; }

        .alert { padding: 12px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <h2>DoDo Admin</h2>
        <ul>
            <li><a href="#overview">Overview</a></li>
            <li><a href="#orders">Manage Orders</a></li>
            <li><a href="#products">Manage Products</a></li>
            <li><a href="#add-product">Add Product</a></li>
            <li><a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a></li>
        </ul>
    </div>

    <!-- Main Content Panel -->
    <div class="main-content">

        <!-- Status Alerts -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Key Business Metrics -->
        <div id="overview" class="stats-grid">
            <div class="card">
                <h3>Total Orders</h3>
                <div class="value"><?= number_format($totalOrders) ?></div>
            </div>
            <div class="card" style="border-left-color: #27ae60;">
                <h3>Total Paid Revenue</h3>
                <div class="value">$<?= number_format($totalRevenue, 2) ?></div>
            </div>
            <div class="card" style="border-left-color: #e67e22;">
                <h3>Active Products</h3>
                <div class="value"><?= number_format($totalProducts) ?></div>
            </div>
        </div>

        <!-- Order Management & Status Updates -->
        <div id="orders" class="section-box">
            <div class="section-header">
                <h2>Customer Orders</h2>
                <!-- Excel Export Trigger -->
                <a href="export_excel.php" class="btn btn-success">📥 Download Excel Report</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Tracking Code</th>
                        <th>Total</th>
                        <th>Current Status</th>
                        <th>Update Status</th>
                        <th>Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="7">No orders recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($o['customer_name']) ?></strong><br>
                                <small><?= htmlspecialchars($o['customer_email']) ?></small>
                            </td>
                            <td><code><?= htmlspecialchars($o['tracking_code']) ?></code></td>
                            <td>$<?= number_format($o['total_amount'], 2) ?></td>
                            <td>
                                <span class="badge status-<?= strtolower($o['status']) ?>">
                                    <?= $o['status'] ?>
                                </span>
                            </td>
                            <td>
                                <!-- Quick Update Tracking Form -->
                                <form method="POST" style="display: flex; gap: 5px;">
                                    <input type="hidden" name="action" value="update_order_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" style="padding: 4px; font-size: 13px;">
                                        <option value="pending" <?= $o['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="processing" <?= $o['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                        <option value="shipped" <?= $o['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="delivered" <?= $o['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="cancelled" <?= $o['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary" style="padding: 4px 8px; font-size: 12px;">Update</button>
                                </form>
                            </td>
                            <td>
                                <a href="invoice.php?order_id=<?= $o['id'] ?>" target="_blank" style="color: var(--primary);">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Add Product Form -->
        <div id="add-product" class="section-box">
            <h2>Add New Product</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_product">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" required placeholder="e.g. DoDo Wireless Earbuds">
                    </div>
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" required placeholder="49.99">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" value="100" required>
                    </div>
                    <div class="form-group">
                        <label>Image URL</label>
                        <input type="text" name="image_url" placeholder="https://example.com/item.jpg">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Enter product details..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </form>
        </div>

        <!-- Existing Products Inventory -->
        <div id="products" class="section-box">
            <h2>Current Inventory</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="5">No products in inventory.</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td>#<?= $p['id'] ?></td>
                            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                            <td>$<?= number_format($p['price'], 2) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td><?= $p['created_at'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>