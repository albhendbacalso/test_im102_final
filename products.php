<?php
// products.php - Full CRUD for Products
require_once 'config.php';
require_once 'auth.php';

requireLogin();

$errors = [];
$success = '';

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    if (!isAdmin()) {
        $errors[] = "Only admins can add products.";
    } else {
        $category_id = (int)$_POST['category_id'];
        $barcode = trim($_POST['barcode'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $cost_price = (float)$_POST['cost_price'];
        $selling_price = (float)$_POST['selling_price'];
        $stock = (int)$_POST['stock'];
        $reorder_level = (int)$_POST['reorder_level'];
        
        if (empty($name)) {
            $errors[] = "Product name is required.";
        }
        if ($cost_price <= 0 || $selling_price <= 0) {
            $errors[] = "Prices must be greater than 0.";
        }
        
        // Check barcode uniqueness
        if (!empty($barcode)) {
            $stmt = $conn->prepare("SELECT id FROM products WHERE barcode = ?");
            $stmt->bind_param("s", $barcode);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = "Barcode already exists.";
            }
            $stmt->close();
        }
        
        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO products (category_id, barcode, name, description, cost_price, selling_price, stock, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssddii", $category_id, $barcode, $name, $description, $cost_price, $selling_price, $stock, $reorder_level);
            
            if ($stmt->execute()) {
                $success = "Product added successfully!";
            } else {
                $errors[] = "Failed to add product.";
            }
            $stmt->close();
        }
    }
}

// Handle Update Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    if (!isAdmin()) {
        $errors[] = "Only admins can update products.";
    } else {
        $id = (int)$_POST['id'];
        $category_id = (int)$_POST['category_id'];
        $barcode = trim($_POST['barcode'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $cost_price = (float)$_POST['cost_price'];
        $selling_price = (float)$_POST['selling_price'];
        $stock = (int)$_POST['stock'];
        $reorder_level = (int)$_POST['reorder_level'];
        
        if (empty($name)) {
            $errors[] = "Product name is required.";
        }
        
        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE products SET category_id=?, barcode=?, name=?, description=?, cost_price=?, selling_price=?, stock=?, reorder_level=? WHERE id=?");
            $stmt->bind_param("isssddiii", $category_id, $barcode, $name, $description, $cost_price, $selling_price, $stock, $reorder_level, $id);
            
            if ($stmt->execute()) {
                $success = "Product updated successfully!";
            } else {
                $errors[] = "Failed to update product.";
            }
            $stmt->close();
        }
    }
}

// Handle Delete Product
if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    
    // Check if product has sales
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE product_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $errors[] = "Cannot delete product with existing sales.";
    } else {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Product deleted successfully!";
        }
    }
    $stmt->close();
}

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Search and Filter
$search = trim($_GET['search'] ?? '');
$category_filter = (int)($_GET['category'] ?? 0);

if (!empty($search) && $category_filter > 0) {
    $sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE (p.name LIKE ? OR p.barcode LIKE ?) AND p.category_id = ? ORDER BY p.name ASC";
    $stmt = $conn->prepare($sql);
    $search_param = "%$search%";
    $stmt->bind_param("ssi", $search_param, $search_param, $category_filter);
    $stmt->execute();
    $products = $stmt->get_result();
} elseif (!empty($search)) {
    $sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.name LIKE ? OR p.barcode LIKE ? ORDER BY p.name ASC";
    $stmt = $conn->prepare($sql);
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $products = $stmt->get_result();
} elseif ($category_filter > 0) {
    $sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? ORDER BY p.name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_filter);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC");
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Sari-Sari Store</title>
    <link rel="stylesheet" href="style.css?<?php echo time(); ?>">
    <style>
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .search-box input { flex: 1; min-width: 200px; }
        .btn-small { padding: 6px 12px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; margin-right: 5px; }
        .btn-delete { background: #ff6b6b; }
        .low-stock { color: #ff6b6b; font-weight: bold; }
        .out-of-stock { background: #ff6b6b; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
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
        
        <!-- Add/Edit Form -->
        <?php if (isAdmin()): ?>
            <div class="content-box">
                <h2><?php echo $edit_product ? 'Edit' : 'Add New'; ?> Product</h2>
                <form method="POST" action="">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category_id" required>
                                <option value="">-- Select --</option>
                                <?php 
                                $cats = $conn->query("SELECT * FROM categories ORDER BY name");
                                while ($cat = $cats->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_product && $edit_product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Barcode</label>
                            <input type="text" name="barcode" value="<?php echo htmlspecialchars($edit_product['barcode'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($edit_product['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" name="description" value="<?php echo htmlspecialchars($edit_product['description'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Cost Price (₱) *</label>
                            <input type="number" step="0.01" name="cost_price" value="<?php echo $edit_product['cost_price'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Selling Price (₱) *</label>
                            <input type="number" step="0.01" name="selling_price" value="<?php echo $edit_product['selling_price'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Stock *</label>
                            <input type="number" name="stock" value="<?php echo $edit_product['stock'] ?? 0; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Reorder Level *</label>
                            <input type="number" name="reorder_level" value="<?php echo $edit_product['reorder_level'] ?? 10; ?>" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="<?php echo $edit_product ? 'update_product' : 'add_product'; ?>" class="btn">
                        <?php echo $edit_product ? '✏️ Update' : '➕ Add'; ?> Product
                    </button>
                    
                    <?php if ($edit_product): ?>
                        <a href="products.php" class="btn" style="display: inline-block; background: #999; margin-left: 10px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Search -->
        <div class="content-box">
            <h2>Search Products</h2>
            <form method="GET">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search by name or barcode..." value="<?php echo htmlspecialchars($search); ?>">
                    <select name="category">
                        <option value="0">All Categories</option>
                        <?php 
                        $cats = $conn->query("SELECT * FROM categories ORDER BY name");
                        while ($cat = $cats->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="btn">🔍 Search</button>
                    <?php if ($search || $category_filter): ?>
                        <a href="products.php" class="btn" style="background: #999;">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Products List -->
        <div class="content-box">
            <h2>All Products (<?php echo $products->num_rows; ?>)</h2>
            
            <?php if ($products->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Cost</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <?php if (isAdmin()): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    <td>₱<?php echo number_format($product['cost_price'], 2); ?></td>
                                    <td>₱<?php echo number_format($product['selling_price'], 2); ?></td>
                                    <td>
                                        <?php if ($product['stock'] == 0): ?>
                                            <span class="out-of-stock">0</span>
                                        <?php elseif ($product['stock'] <= $product['reorder_level']): ?>
                                            <span class="low-stock"><?php echo $product['stock']; ?> ⚠️</span>
                                        <?php else: ?>
                                            <?php echo $product['stock']; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($product['stock'] == 0): ?>
                                            <span style="color: #ff6b6b;">Out of Stock</span>
                                        <?php elseif ($product['stock'] <= $product['reorder_level']): ?>
                                            <span style="color: #ffa94d;">Low Stock</span>
                                        <?php else: ?>
                                            <span style="color: #51cf66;">In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (isAdmin()): ?>
                                        <td>
                                            <a href="?edit=<?php echo $product['id']; ?>" class="btn-small">✏️ Edit</a>
                                            <a href="?delete=<?php echo $product['id']; ?>" class="btn-small btn-delete" onclick="return confirm('Delete this product?');">🗑️</a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">No products found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>