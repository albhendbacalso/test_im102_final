<?php
// sales.php - Record Sales Transactions
require_once 'config.php';
require_once 'auth.php';

requireLogin();

$errors = [];
$success = '';

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($product_id <= 0 || $quantity <= 0) {
        $errors[] = "Invalid product or quantity.";
    } else {
        // Get product details
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$product) {
            $errors[] = "Product not found.";
        } elseif ($product['stock'] < $quantity) {
            $errors[] = "Insufficient stock. Available: " . $product['stock'];
        } else {
            // Add to session cart
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            $_SESSION['cart'][$product_id] = [
                'name' => $product['name'],
                'price' => $product['selling_price'],
                'quantity' => $quantity,
                'stock' => $product['stock']
            ];
            
            $success = "Product added to cart!";
        }
    }
}

// Handle Remove from Cart
if (isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$remove_id])) {
        unset($_SESSION['cart'][$remove_id]);
        $success = "Product removed from cart.";
    }
}

// Handle Complete Sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_sale'])) {
    if (empty($_SESSION['cart'])) {
        $errors[] = "Cart is empty.";
    } else {
        $customer_name = trim($_POST['customer_name'] ?? '');
        $payment_method = $_POST['payment_method'] ?? 'cash';
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            foreach ($_SESSION['cart'] as $product_id => $item) {
                $quantity = $item['quantity'];
                $unit_price = $item['price'];
                $total_amount = $quantity * $unit_price;
                $user_id = getUserId();
                
                // Insert sale record
                $stmt = $conn->prepare("INSERT INTO sales (product_id, user_id, quantity, unit_price, total_amount, customer_name, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiddss", $product_id, $user_id, $quantity, $unit_price, $total_amount, $customer_name, $payment_method);
                $stmt->execute();
                $stmt->close();
                
                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->bind_param("ii", $quantity, $product_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Commit transaction
            $conn->commit();
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            $success = "Sale completed successfully!";
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $errors[] = "Sale failed: " . $e->getMessage();
        }
    }
}

// Get products for dropdown (only in stock)
$products = $conn->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.stock > 0
    ORDER BY p.name ASC
");

// Calculate cart total
$cart_total = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_total += $item['price'] * $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Sale - Sari-Sari Store</title>
    <link rel="stylesheet" href="style.css?<?php echo time(); ?>">
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 10px;
            align-items: end;
        }
        .total-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 4px;
            margin-top: 20px;
            text-align: right;
        }
        .total-box h3 {
            margin: 0;
            color: #333;
        }
        .total-box .amount {
            font-size: 36px;
            font-weight: bold;
            color: #51cf66;
            margin-top: 10px;
        }
        .btn-remove {
            padding: 6px 12px;
            background: #ff6b6b;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
        }
        .empty-cart {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .btn-complete {
            background: #51cf66;
            font-size: 18px;
            padding: 15px 30px;
        }
        .btn-complete:hover {
            background: #40c057;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dashboard-page">
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <a href="index.php" class="back-link">← Back to Dashboard</a>
        
        <?php if (!empty($errors)): ?>
            <div class="content-box">
                <div class="error-box">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="content-box">
                <div class="success-box"><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>
        
        <!-- Add Product to Cart -->
        <div class="content-box">
            <h2>Add Product</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="product_id">Select Product</label>
                        <select id="product_id" name="product_id" required onchange="updatePrice()">
                            <option value="">-- Select Product --</option>
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <option 
                                    value="<?php echo $product['id']; ?>"
                                    data-price="<?php echo $product['selling_price']; ?>"
                                    data-stock="<?php echo $product['stock']; ?>"
                                >
                                    <?php echo htmlspecialchars($product['name']); ?> 
                                    (₱<?php echo number_format($product['selling_price'], 2); ?>) 
                                    - Stock: <?php echo $product['stock']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input 
                            type="number" 
                            id="quantity" 
                            name="quantity" 
                            min="1" 
                            value="1"
                            required
                            onchange="updatePrice()"
                        >
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="add_to_cart" class="btn">➕ Add to Cart</button>
                    </div>
                </div>
                
                <p id="price-info" style="color: #666; margin-top: 10px;"></p>
            </form>
        </div>
        
        <!-- Shopping Cart -->
        <div class="content-box">
            <h2>Shopping Cart</h2>
            
            <?php if (!empty($_SESSION['cart'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                <td>
                                    <a 
                                        href="?remove=<?php echo $product_id; ?>" 
                                        class="btn-remove"
                                        onclick="return confirm('Remove this item?');"
                                    >🗑️ Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="total-box">
                    <h3>Total Amount</h3>
                    <div class="amount">₱<?php echo number_format($cart_total, 2); ?></div>
                </div>
                
                <!-- Complete Sale Form -->
                <form method="POST" action="" style="margin-top: 20px;">
                    <div class="form-row" style="grid-template-columns: 1fr 1fr;">
                        <div class="form-group">
                            <label for="customer_name">Customer Name (Optional)</label>
                            <input 
                                type="text" 
                                id="customer_name" 
                                name="customer_name" 
                                placeholder="Walk-in customer"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="cash">Cash</option>
                                <option value="gcash">GCash</option>
                                <option value="credit">Credit</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="complete_sale" class="btn btn-complete">
                        ✅ Complete Sale (₱<?php echo number_format($cart_total, 2); ?>)
                    </button>
                </form>
                
            <?php else: ?>
                <div class="empty-cart">
                    <h3>🛒 Cart is Empty</h3>
                    <p>Add products to start a new sale</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function updatePrice() {
            const select = document.getElementById('product_id');
            const option = select.options[select.selectedIndex];
            const quantity = document.getElementById('quantity');
            const priceInfo = document.getElementById('price-info');
            
            if (option.value) {
                const price = parseFloat(option.dataset.price);
                const stock = parseInt(option.dataset.stock);
                const qty = parseInt(quantity.value) || 1;
                const total = price * qty;
                
                quantity.max = stock;
                
                priceInfo.innerHTML = `Price: ₱${price.toFixed(2)} × ${qty} = <strong>₱${total.toFixed(2)}</strong> | Available Stock: ${stock}`;
            } else {
                priceInfo.innerHTML = '';
            }
        }
    </script>
</body>
</html>