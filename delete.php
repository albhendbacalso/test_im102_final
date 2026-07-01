<?php
include "config.php";
include "auth.php";

// ADMIN ONLY: Staff cannot delete products
requireAdmin();

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);


// Handle POST request (actual deletion)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sql = "DELETE FROM products WHERE id = $id";
    
    if ($conn->query($sql)) {
        header("Location: index.php");
        exit;
    } else {
        $error = "Error deleting product: " . $conn->error;
    }
}

// Fetch product details
$sql = "
    SELECT 
        p.*,
        c.name AS category,
        s.name AS supplier
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.id = $id
";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: index.php");
    exit;
}

$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Product - Inventory System</title>
    <link rel="stylesheet" href="style.css?">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="delete-confirmation">
        <div class="warning-icon">⚠️</div>
        <h2>Are you sure you want to delete this product?</h2>
        <p class="warning-text">This action cannot be undone.</p>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="product-details">
            <table>
                <tr>
                    <th>Product Name:</th>
                    <td><?= htmlspecialchars($product['name']); ?></td>
                </tr>
                <tr>
                    <th>Description:</th>
                    <td><?= htmlspecialchars($product['description']); ?></td>
                </tr>
                <tr>
                    <th>Price:</th>
                    <td>₱<?= number_format($product['price'], 2); ?></td>
                </tr>
                <tr>
                    <th>Stock:</th>
                    <td><?= $product['stock']; ?> units</td>
                </tr>
                <tr>
                    <th>Category:</th>
                    <td><?= htmlspecialchars($product['category']); ?></td>
                </tr>
                <tr>
                    <th>Supplier:</th>
                    <td><?= htmlspecialchars($product['supplier']); ?></td>
                </tr>
                <tr>
                    <th>Total Value:</th>
                    <td><strong>₱<?= number_format($product['price'] * $product['stock'], 2); ?></strong></td>
                </tr>
            </table>
        </div>

        <div class="form-actions">
            <form method="POST" style="display: inline;">
                <button type="submit" class="btn-delete">Yes, Delete Product</button>
            </form>
            <a href="index.php" class="btn-cancel">Cancel</a>
        </div>
    </div>
</div>

</body>
</html>