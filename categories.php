<?php
// categories.php - CRUD for Categories
require_once 'config.php';
require_once 'auth.php';

requireLogin();

$errors = [];
$success = '';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!isAdmin()) {
        $errors[] = "Only admins can add categories.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $errors[] = "Category name is required.";
        }
        
        // Check if exists
        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = "Category already exists.";
            }
            $stmt->close();
        }
        
        // Insert
        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            if ($stmt->execute()) {
                $success = "Category added successfully!";
            } else {
                $errors[] = "Failed to add category.";
            }
            $stmt->close();
        }
    }
}

// Handle Update Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    if (!isAdmin()) {
        $errors[] = "Only admins can update categories.";
    } else {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $errors[] = "Category name is required.";
        }
        
        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $description, $id);
            if ($stmt->execute()) {
                $success = "Category updated successfully!";
            } else {
                $errors[] = "Failed to update category.";
            }
            $stmt->close();
        }
    }
}

// Handle Delete Category
if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    
    // Check if has products
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $errors[] = "Cannot delete category with existing products.";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Category deleted successfully!";
        }
    }
    $stmt->close();
}

// Get category for editing
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_category = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Fetch all categories with product count
$categories = $conn->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Sari-Sari Store</title>
    <link rel="stylesheet" href="style.css?<?php echo time(); ?>">
    <style>
        .btn-small {
            padding: 6px 12px;
            background: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            margin-right: 5px;
        }
        .btn-delete {
            background: #ff6b6b;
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
        
        <!-- Add/Edit Form -->
        <?php if (isAdmin()): ?>
            <div class="content-box">
                <h2><?php echo $edit_category ? 'Edit' : 'Add'; ?> Category</h2>
                <form method="POST" action="">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_category['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="name">Category Name *</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <input 
                            type="text" 
                            id="description" 
                            name="description" 
                            value="<?php echo htmlspecialchars($edit_category['description'] ?? ''); ?>"
                        >
                    </div>
                    
                    <button type="submit" name="<?php echo $edit_category ? 'update_category' : 'add_category'; ?>" class="btn">
                        <?php echo $edit_category ? '✏️ Update' : '➕ Add'; ?> Category
                    </button>
                    
                    <?php if ($edit_category): ?>
                        <a href="categories.php" class="btn" style="display: inline-block; background: #999; margin-left: 10px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Categories List -->
        <div class="content-box">
            <h2>All Categories (<?php echo $categories->num_rows; ?>)</h2>
            
            <?php if ($categories->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Created</th>
                            <?php if (isAdmin()): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($category['description'] ?? '—'); ?></td>
                                <td><?php echo $category['product_count']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($category['created_at'])); ?></td>
                                <?php if (isAdmin()): ?>
                                    <td>
                                        <a href="?edit=<?php echo $category['id']; ?>" class="btn-small">✏️ Edit</a>
                                        <?php if ($category['product_count'] == 0): ?>
                                            <a 
                                                href="?delete=<?php echo $category['id']; ?>" 
                                                class="btn-small btn-delete"
                                                onclick="return confirm('Delete this category?');"
                                            >🗑️ Delete</a>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">No categories yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>