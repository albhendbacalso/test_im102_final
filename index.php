<?php
// index.php - Dashboard
require_once 'config.php';
require_once 'auth.php';

requireLogin();

// Get statistics
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock <= reorder_level")->fetch_assoc()['count'];
$total_sales_today = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'];

// Get recent sales
$recent_sales = $conn->query("
    SELECT s.*, p.name as product_name, u.username as seller
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.user_id = u.id
    ORDER BY s.sale_date DESC
    LIMIT 5
");

// Get low stock products
$low_stock_products = $conn->query("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.stock <= p.reorder_level
    ORDER BY p.stock ASC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sari-Sari Store</title>
    <link rel="stylesheet" href="style.css?<?php echo time(); ?>">
</head>
<body class="dashboard-page">
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <!-- Statistics Cards -->
        <div class="stats">
            <div class="stat-card">
                <h3>Total Products</h3>
                <div class="number"><?php echo $total_products; ?></div>
            </div>
            <div class="stat-card">
                <h3>Categories</h3>
                <div class="number"><?php echo $total_categories; ?></div>
            </div>
            <div class="stat-card warning">
                <h3>Low Stock Items</h3>
                <div class="number"><?php echo $low_stock; ?></div>
            </div>
            <div class="stat-card success">
                <h3>Sales Today</h3>
                <div class="number">₱<?php echo number_format($total_sales_today, 2); ?></div>
            </div>
        </div>
        
        <!-- Recent Sales -->
        <div class="content-box">
            <h2>📝 Recent Sales</h2>
            <?php if ($recent_sales->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Qty</th>
                            <th>Amount</th>
                            <th>Seller</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $sale['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($sale['product_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                <td><?php echo $sale['quantity']; ?></td>
                                <td>₱<?php echo number_format($sale['total_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($sale['seller']); ?></td>
                                <td><?php echo date('M d, g:i A', strtotime($sale['sale_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">No sales yet today.</p>
            <?php endif; ?>
        </div>
        
        <!-- Low Stock Alert -->
        <?php if ($low_stock_products->num_rows > 0): ?>
            <div class="content-box">
                <h2>⚠️ Low Stock Alert</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Reorder Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($product = $low_stock_products->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                <td style="color: #ff6b6b; font-weight: bold;"><?php echo $product['stock']; ?></td>
                                <td><?php echo $product['reorder_level']; ?></td>
                                <td>
                                    <?php if ($product['stock'] == 0): ?>
                                        <span style="color: #ff6b6b;">❌ Out of Stock</span>
                                    <?php else: ?>
                                        <span style="color: #ffa94d;">⚠️ Low Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>