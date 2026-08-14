<?php
// index.php - Project DoDo Store Homepage
session_start();
require_once 'db.php';

// Fetch all available products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $error = "Unable to load products. Please ensure your database is set up correctly.";
}

// Calculate total cart items count
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DoDo - Online Shopping Store</title>
    <style>
        :root {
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
        
        /* Navigation Bar */
        .navbar {
            background-color: var(--primary);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .navbar a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 500;
        }
        .navbar a:hover {
            text-decoration: underline;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .hero-banner {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 40px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
        }
        .product-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease;
        }
        .product-card:hover {
            transform: translateY(-4px);
        }
        .product-img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            background-color: #eee;
        }
        .product-info {
            padding: 15px;
            flex-grow: 1;
        }
        .product-title {
            font-size: 18px;
            margin: 0 0 10px 0;
            color: var(--primary);
        }
        .product-description {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }
        .product-price {
            font-size: 20px;
            font-weight: bold;
            color: var(--accent);
            margin-bottom: 15px;
        }

        /* Action Buttons */
        .card-actions {
            padding: 0 15px 15px 15px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .btn {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            box-sizing: border-box;
        }
        .btn-cart {
            background-color: #3498db;
            color: white;
        }
        .btn-buy {
            background-color: var(--accent);
            color: white;
        }
        .btn:hover {
            opacity: 0.9;
        }
        .badge {
            background-color: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
        }
        .alert {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <!-- Header Navigation Bar -->
    <div class="navbar">
        <div class="logo">🦤 DoDo</div>
        <div>
            <a href="index.php">Home</a>
            <a href="track.php">Track Order</a>
            <a href="cart.php">Cart <span class="badge"><?= $cartCount ?></span></a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" style="color: #f1c40f;">Admin Dashboard</a>
                <?php endif; ?>
                <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
            <?php else: ?>
                <a href="login.php">Sign In</a>
                <a href="register.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container">
        
        <!-- Banner -->
        <div class="hero-banner">
            <h1>Welcome to DoDo Store</h1>
            <p>Discover great products with fast shipping and instant order tracking!</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <h2>Featured Products</h2>

        <!-- Product Catalog List -->
        <div class="product-grid">
            <?php if (empty($products)): ?>
                <p>No products available at the moment. Please add products from the Admin Dashboard.</p>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <img 
                            src="<?= !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : 'https://via.placeholder.com/300x180?text=DoDo+Product' ?>" 
                            alt="<?= htmlspecialchars($product['name']) ?>" 
                            class="product-img"
                        >
                        <div class="product-info">
                            <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                            <div class="product-price">$<?= number_format($product['price'], 2) ?></div>
                        </div>

                        <div class="card-actions">
                            <!-- Add to Cart Form -->
                            <form action="cart.php" method="POST">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="btn btn-cart">Add to Cart</button>
                            </form>

                            <!-- Buy Now Form -->
                            <form action="checkout.php" method="POST">
                                <input type="hidden" name="direct_product_id" value="<?= $product['id'] ?>">
                                <button type="submit" class="btn btn-buy">Buy Now</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>