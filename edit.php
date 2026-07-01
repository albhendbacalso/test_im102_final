<?php
include "config.php";
include "auth.php";

// ADMIN ONLY: Staff cannot edit products
requireAdmin();

$error = '';
$product = null;

// Get product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);


// Rest of your existing edit.php code...

// Get product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize inputs
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = intval($_POST['category_id']);
    $supplier_id = intval($_POST['supplier_id']);
    
    // Validation
    if (empty($name)) {
        $error = "Product name is required";
    } elseif ($price <= 0) {
        $error = "Price must be greater than 0";
    } elseif ($stock < 0) {
        $error = "Stock cannot be negative";
    } elseif ($category_id == 0) {
        $error = "Please select a category";
    } elseif ($supplier_id == 0) {
        $error = "Please select a supplier";
    } else {
        // Escape strings for SQL
        $name = $conn->real_escape_string($name);
        $description = $conn->real_escape_string($description);
        
        // Update query
        $sql = "UPDATE products 
                SET name = '$name', 
                    description = '$description', 
                    price = $price, 
                    stock = $stock, 
                    category_id = $category_id, 
                    supplier_id = $supplier_id
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Fetch product data
$result = $conn->query("SELECT * FROM products WHERE id = $id");
if ($result->num_rows == 0) {
    header("Location: index.php");
    exit;
}
$product = $result->fetch_assoc();

// Get categories for dropdown
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");

// Get suppliers for dropdown
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product - Inventory System</title>
    <link rel="stylesheet" href="style.css?">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <h1>Edit Product</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" class="form-product">
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" required 
                   value="<?= htmlspecialchars($product['name']); ?>">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= htmlspecialchars($product['description']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (₱) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" required
                       value="<?= $product['price']; ?>">
            </div>

            <div class="form-group">
                <label for="stock">Stock Quantity *</label>
                <input type="number" id="stock" name="stock" min="0" required
                       value="<?= $product['stock']; ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['id']; ?>" 
                                <?= $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="supplier_id">Supplier *</label>
                <select id="supplier_id" name="supplier_id" required>
                    <option value="">-- Select Supplier --</option>
                    <?php while ($sup = $suppliers->fetch_assoc()): ?>
                        <option value="<?= $sup['id']; ?>"
                                <?= $sup['id'] == $product['supplier_id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($sup['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">Update Product</button>
            <a href="index.php" class="btn-cancel">Cancel</a>
        </div>
    </form>
</div>

</body>
</html>