<?php
/**
 * Admin Header Template
 * 
 * Common header for all admin pages including navigation, user menu,
 * and admin-specific functionality. Provides consistent layout and
 * quick access to admin features.
 */
?>
<header class="admin-header">
    <div class="admin-header-content">
        <div class="admin-logo">
            <a href="<?php echo url('admin/'); ?>">
                <strong><?php echo escapeOutput(APP_NAME); ?></strong>
                <span class="admin-badge">Admin</span>
            </a>
        </div>
        
        <nav class="admin-nav">
            <a href="<?php echo url('admin/'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                Dashboard
            </a>
            <a href="<?php echo url('admin/orders.php'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'orders.php' ? 'active' : ''; ?>">
                Orders
            </a>
            <a href="<?php echo url('admin/products.php'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : ''; ?>">
                Products
            </a>
            <a href="<?php echo url('admin/categories.php'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : ''; ?>">
                Categories
            </a>
            <a href="<?php echo url('admin/users.php'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                Users
            </a>
            <a href="<?php echo url('admin/reports.php'); ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
                Reports
            </a>
        </nav>
        
        <div class="admin-user-menu">
            <div class="user-info">
                <span class="user-name"><?php echo escapeOutput(getCurrentUser()['name']); ?></span>
                <span class="user-role">Administrator</span>
            </div>
            
            <div class="user-actions">
                <a href="<?php echo url('/'); ?>" class="btn btn-sm btn-outline" target="_blank">
                    View Store
                </a>
                <a href="<?php echo url('logout.php'); ?>" class="btn btn-sm btn-secondary">
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>