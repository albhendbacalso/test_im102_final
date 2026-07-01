<?php
// navbar.php - Reusable Navigation
?>
<nav class="navbar">
    <h2>🏪 Sari-Sari Store</h2>
    <div class="user-info">
        <span>Welcome, <strong><?php echo htmlspecialchars(getUsername()); ?></strong></span>
        <span class="badge badge-<?php echo getRole(); ?>"><?php echo strtoupper(getRole()); ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="nav-menu">
    <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
        📊 Dashboard
    </a>
    <a href="sales.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
        💰 New Sale
    </a>
    <a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
        📦 Products
    </a>
    <a href="categories.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
        🏷️ Categories
    </a>
    <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
        📈 Reports
    </a>
    <?php if (isAdmin()): ?>
        <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            👥 Users
        </a>
    <?php endif; ?>
</div>