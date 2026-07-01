<?php
include "config.php";
include "auth.php";

// Allow both admin and staff to add products
requireLogin();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize inputs
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
    
    // Get current user ID for tracking
    $added_by = getUserId();
    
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
        
        // Insert query with added_by tracking
        $sql = "INSERT INTO products (name, description, price, stock, category_id, supplier_id, added_by) 
                VALUES ('$name', '$description', $price, $stock, $category_id, $supplier_id, $added_by)";
        
        if ($conn->query($sql)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Get categories for dropdown
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");

// Get suppliers for dropdown
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product - Inventory System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <h1>Add New Product</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" class="form-product">
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" required 
                   value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (₱) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" required
                       value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="stock">Stock Quantity *</label>
                <input type="number" id="stock" name="stock" min="0" required
                       value="<?= isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : ''; ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['id']; ?>" 
                                <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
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
                                <?= (isset($_POST['supplier_id']) && $_POST['supplier_id'] == $sup['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($sup['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">Add Product</button>
            <a href="index.php" class="btn-cancel">Cancel</a>
        </div>
    </form>
</div>

</body>
</html>