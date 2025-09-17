<?php
/**
 * Admin Sidebar Template
 * 
 * Navigation sidebar for admin panel with organized menu sections
 * and quick access to all administrative functions.
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <nav class="sidebar-nav">
        <div class="nav-section">
            <h4 class="nav-section-title">Overview</h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?php echo url('admin/'); ?>" class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📊</span>
                        <span class="nav-label">Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/reports.php'); ?>" class="nav-link <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📈</span>
                        <span class="nav-label">Reports</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <h4 class="nav-section-title">Sales</h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?php echo url('admin/orders.php'); ?>" class="nav-link <?php echo $currentPage === 'orders.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">🛒</span>
                        <span class="nav-label">Orders</span>
                        <?php
                        // Show pending orders count
                        try {
                            $orderService = new OrderService();
                            $pendingCount = count($orderService->getOrdersRequiringAttention());
                            if ($pendingCount > 0) {
                                echo '<span class="nav-badge">' . $pendingCount . '</span>';
                            }
                        } catch (Exception $e) {
                            // Ignore errors in sidebar
                        }
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/payments.php'); ?>" class="nav-link <?php echo $currentPage === 'payments.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">💳</span>
                        <span class="nav-label">Payments</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <h4 class="nav-section-title">Catalog</h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?php echo url('admin/products.php'); ?>" class="nav-link <?php echo $currentPage === 'products.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📦</span>
                        <span class="nav-label">Products</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/categories.php'); ?>" class="nav-link <?php echo $currentPage === 'categories.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📁</span>
                        <span class="nav-label">Categories</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/inventory.php'); ?>" class="nav-link <?php echo $currentPage === 'inventory.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📋</span>
                        <span class="nav-label">Inventory</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <h4 class="nav-section-title">Customers</h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?php echo url('admin/users.php'); ?>" class="nav-link <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">👥</span>
                        <span class="nav-label">Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/carts.php'); ?>" class="nav-link <?php echo $currentPage === 'carts.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">🛍️</span>
                        <span class="nav-label">Shopping Carts</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <h4 class="nav-section-title">System</h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?php echo url('admin/settings.php'); ?>" class="nav-link <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-label">Settings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('admin/logs.php'); ?>" class="nav-link <?php echo $currentPage === 'logs.php' ? 'active' : ''; ?>">
                        <span class="nav-icon">📝</span>
                        <span class="nav-label">Logs</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        <div class="quick-stats">
            <div class="stat-item">
                <span class="stat-label">System Status</span>
                <span class="stat-value status-good">Online</span>
            </div>
        </div>
    </div>
</aside>