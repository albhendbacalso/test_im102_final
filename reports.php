<?php
// reports.php - Sales Reports with Search and Filter
require_once 'config.php';
require_once 'auth.php';

requireLogin();

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today
$search = trim($_GET['search'] ?? '');
$payment_method = $_GET['payment_method'] ?? '';

// Build base WHERE clause for date range
$base_where = "WHERE DATE(s.sale_date) BETWEEN ? AND ?";
$base_params = [$start_date, $end_date];
$base_types = 'ss';

// Build full WHERE clause with search and payment filter
$full_where = $base_where;
$full_params = $base_params;
$full_types = $base_types;

if (!empty($search)) {
    $full_where .= " AND (p.name LIKE ? OR s.customer_name LIKE ?)";
    $search_param = "%$search%";
    $full_params[] = $search_param;
    $full_params[] = $search_param;
    $full_types .= 'ss';
}

if (!empty($payment_method)) {
    $full_where .= " AND s.payment_method = ?";
    $full_params[] = $payment_method;
    $full_types .= 's';
}

// Fetch sales with filters
$sql = "
    SELECT s.*, p.name as product_name, u.username as seller_name
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.user_id = u.id
    $full_where
    ORDER BY s.sale_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($full_types, ...$full_params);
$stmt->execute();
$sales = $stmt->get_result();

// Calculate summary statistics (use base_where - without product name search)
$summary_sql = "
    SELECT 
        COUNT(*) as total_transactions,
        SUM(quantity) as total_items_sold,
        SUM(total_amount) as total_revenue
    FROM sales s
    $base_where
";

if (!empty($payment_method)) {
    $summary_sql .= " AND s.payment_method = ?";
    $summary_params = $base_params;
    $summary_params[] = $payment_method;
    $summary_types = $base_types . 's';
} else {
    $summary_params = $base_params;
    $summary_types = $base_types;
}

$stmt = $conn->prepare($summary_sql);
$stmt->bind_param($summary_types, ...$summary_params);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

// Get top selling products
$top_products_stmt = $conn->prepare("
    SELECT 
        p.name as product_name,
        SUM(s.quantity) as total_quantity,
        SUM(s.total_amount) as total_sales
    FROM sales s
    JOIN products p ON s.product_id = p.id
    WHERE DATE(s.sale_date) BETWEEN ? AND ?
    GROUP BY s.product_id
    ORDER BY total_quantity DESC
    LIMIT 5
");
$top_products_stmt->bind_param('ss', $start_date, $end_date);
$top_products_stmt->execute();
$top_products_result = $top_products_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports - Sari-Sari Store</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background-color: #f4f4f4;
            display: block;
            padding: 0;
        }
        
        .navbar {
            background-color: #4a90e2;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h2 { margin: 0; }
        
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            background: rgba(255,255,255,0.3);
        }
        
        .btn-logout {
            padding: 8px 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        
        .main-content {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #4a90e2;
            text-decoration: none;
        }
        
        .content-box {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #4a90e2;
        }
        
        .stat-card.success .number {
            color: #51cf66;
        }
        
        .filter-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .filter-box input,
        .filter-box select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }
        
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background-color: #4a90e2;
            color: white;
        }
        
        tr:hover { background-color: #f9f9f9; }
        
        .payment-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .payment-cash {
            background: #ffe066;
            color: #333;
        }
        
        .payment-gcash {
            background: #74c0fc;
            color: #fff;
        }
        
        .btn-print {
            background: #51cf66;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            display: inline-block;
            margin-top: 20px;
        }
        
        @media print {
            .navbar, .filter-box, .btn-print, .back-link {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>📊 Sales Reports</h2>
        <div class="user-info">
            <span><?php echo htmlspecialchars(getUsername()); ?></span>
            <span class="badge"><?php echo strtoupper(getRole()); ?></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    
    <div class="main-content">
        <a href="index.php" class="back-link">← Back to Dashboard</a>
        
        <!-- Filter Form -->
        <div class="content-box">
            <h2>Filter Reports</h2>
            <form method="GET" action="">
                <div class="filter-box">
                    <div>
                        <label for="start_date" style="display: block; margin-bottom: 5px; font-size: 14px;">Start Date</label>
                        <input 
                            type="date" 
                            id="start_date" 
                            name="start_date" 
                            value="<?php echo htmlspecialchars($start_date); ?>"
                        >
                    </div>
                    
                    <div>
                        <label for="end_date" style="display: block; margin-bottom: 5px; font-size: 14px;">End Date</label>
                        <input 
                            type="date" 
                            id="end_date" 
                            name="end_date" 
                            value="<?php echo htmlspecialchars($end_date); ?>"
                        >
                    </div>
                    
                    <div>
                        <label for="search" style="display: block; margin-bottom: 5px; font-size: 14px;">Search</label>
                        <input 
                            type="text" 
                            id="search" 
                            name="search" 
                            placeholder="Product or customer..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>
                    
                    <div>
                        <label for="payment_method" style="display: block; margin-bottom: 5px; font-size: 14px;">Payment Method</label>
                        <select id="payment_method" name="payment_method">
                            <option value="">All</option>
                            <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="gcash" <?php echo $payment_method === 'gcash' ? 'selected' : ''; ?>>GCash</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn">🔍 Filter</button>
                <a href="reports.php" class="btn" style="display: inline-block; background: #999; margin-left: 10px;">Clear Filters</a>
            </form>
        </div>
        
        <!-- Summary Statistics -->
        <div class="stats">
            <div class="stat-card">
                <h3>Total Transactions</h3>
                <div class="number"><?php echo number_format($summary['total_transactions']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Items Sold</h3>
                <div class="number"><?php echo number_format($summary['total_items_sold']); ?></div>
            </div>
            <div class="stat-card success">
                <h3>Total Revenue</h3>
                <div class="number">₱<?php echo number_format($summary['total_revenue'], 2); ?></div>
            </div>
        </div>
        
        <!-- Top Selling Products -->
        <?php if ($top_products_result->num_rows > 0): ?>
            <div class="content-box">
                <h2>Top 5 Best Sellers</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity Sold</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($top = $top_products_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($top['product_name']); ?></strong></td>
                                <td><?php echo number_format($top['total_quantity']); ?></td>
                                <td>₱<?php echo number_format($top['total_sales'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Sales Transactions -->
        <div class="content-box">
            <h2>Sales Transactions (<?php echo $sales->num_rows; ?>)</h2>
            <p style="color: #666; margin-bottom: 10px;">
                Period: <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
            </p>
            
            <?php if ($sales->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Customer</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Seller</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $daily_total = 0;
                            while ($sale = $sales->fetch_assoc()): 
                                $daily_total += $sale['total_amount'];
                            ?>
                                <tr>
                                    <td><?php echo date('M d, Y g:i A', strtotime($sale['sale_date'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($sale['product_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                    <td><?php echo $sale['quantity']; ?></td>
                                    <td>₱<?php echo number_format($sale['unit_price'], 2); ?></td>
                                    <td><strong>₱<?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="payment-badge payment-<?php echo $sale['payment_method']; ?>">
                                            <?php echo strtoupper($sale['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($sale['seller_name']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background: #f9f9f9; font-weight: bold;">
                                <td colspan="5" style="text-align: right;">TOTAL:</td>
                                <td colspan="3">₱<?php echo number_format($daily_total, 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <button onclick="window.print()" class="btn-print">🖨️ Print Report</button>
                
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 40px;">
                    No sales found for the selected period.
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>