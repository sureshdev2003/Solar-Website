<?php
/**
 * Admin Dashboard
 * 
 * This is the main admin dashboard providing overview statistics, recent activity,
 * and quick access to all administrative functions. Includes analytics widgets,
 * alerts, and navigation to all admin features.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../src/services/OrderService.php';
require_once __DIR__ . '/../../src/services/ProductService.php';
require_once __DIR__ . '/../../src/services/CartService.php';
require_once __DIR__ . '/../../src/models/User.php';

// Require admin access
requireAdmin();

$orderService = new OrderService();
$productService = new ProductService();
$cartService = new CartService();
$userModel = new User();

// Get dashboard statistics
try {
    $orderStats = $orderService->getOrderStatistics(30);
    $productStats = $productService->getProductStats();
    $cartStats = $cartService->getCartStatistics();
    $topProducts = $orderService->getTopSellingProducts(5, 30);
    $recentOrders = $orderService->getAllOrders([], 1, 5);
    $ordersRequiringAttention = $orderService->getOrdersRequiringAttention();
    
    // Get user statistics
    $userStats = [
        'total_users' => $userModel->count(),
        'new_users_30d' => $userModel->count(['created_at >= ?'], [date('Y-m-d H:i:s', strtotime('-30 days'))]),
        'admin_users' => $userModel->count(['role' => 'admin'])
    ];
    
} catch (Exception $e) {
    $error = 'Failed to load dashboard data: ' . $e->getMessage();
}

$pageTitle = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeOutput($pageTitle . ' - ' . APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/base.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
</head>
<body class="admin-layout">
    <?php include __DIR__ . '/../../templates/admin-header.php'; ?>
    
    <div class="admin-container">
        <?php include __DIR__ . '/../../templates/admin-sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?php echo escapeOutput(getCurrentUser()['name']); ?>!</p>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo escapeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($ordersRequiringAttention)): ?>
                    <div class="alert alert-warning">
                        <h4>Orders Requiring Attention (<?php echo count($ordersRequiringAttention); ?>)</h4>
                        <ul>
                            <?php foreach (array_slice($ordersRequiringAttention, 0, 3) as $alert): ?>
                                <li>
                                    <a href="<?php echo url("admin/orders.php?id={$alert['order_id']}"); ?>">
                                        <?php echo escapeOutput($alert['message']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (count($ordersRequiringAttention) > 3): ?>
                            <p><a href="<?php echo url('admin/orders.php'); ?>">View all alerts</a></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-content">
                            <h3>Total Revenue</h3>
                            <div class="stat-value"><?php echo $orderStats['formatted_total_revenue'] ?? '$0.00'; ?></div>
                            <div class="stat-change">
                                Last 30 days: <?php echo $orderStats['formatted_recent_revenue'] ?? '$0.00'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🛒</div>
                        <div class="stat-content">
                            <h3>Total Orders</h3>
                            <div class="stat-value"><?php echo $orderStats['total_orders'] ?? 0; ?></div>
                            <div class="stat-change">
                                Recent: <?php echo $orderStats['recent_orders'] ?? 0; ?> orders
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📦</div>
                        <div class="stat-content">
                            <h3>Products</h3>
                            <div class="stat-value"><?php echo $productStats['total_products'] ?? 0; ?></div>
                            <div class="stat-change">
                                In stock: <?php echo $productStats['in_stock_products'] ?? 0; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-content">
                            <h3>Customers</h3>
                            <div class="stat-value"><?php echo $userStats['total_users'] ?? 0; ?></div>
                            <div class="stat-change">
                                New: <?php echo $userStats['new_users_30d'] ?? 0; ?> this month
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-content">
                            <h3>Avg Order Value</h3>
                            <div class="stat-value"><?php echo $orderStats['formatted_avg_order_value'] ?? '$0.00'; ?></div>
                            <div class="stat-change">
                                Success rate: <?php echo number_format($orderStats['success_rate'] ?? 0, 1); ?>%
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🛍️</div>
                        <div class="stat-content">
                            <h3>Active Carts</h3>
                            <div class="stat-value"><?php echo $cartStats['carts_with_items'] ?? 0; ?></div>
                            <div class="stat-change">
                                Value: <?php echo $cartStats['formatted_total_value'] ?? '$0.00'; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Main Content Grid -->
                <div class="dashboard-grid">
                    <!-- Recent Orders -->
                    <div class="dashboard-widget">
                        <div class="widget-header">
                            <h3>Recent Orders</h3>
                            <a href="<?php echo url('admin/orders.php'); ?>" class="btn btn-sm btn-outline">View All</a>
                        </div>
                        <div class="widget-content">
                            <?php if (!empty($recentOrders['data'])): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Customer</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders['data'] as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="<?php echo url("admin/orders.php?id={$order['id']}"); ?>">
                                                            <?php echo escapeOutput($order['order_number']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo escapeOutput($order['customer_name'] ?? 'Guest'); ?></td>
                                                    <td><?php echo $order['formatted_total']; ?></td>
                                                    <td>
                                                        <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                                            <?php echo escapeOutput($order['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="no-data">No recent orders found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Top Products -->
                    <div class="dashboard-widget">
                        <div class="widget-header">
                            <h3>Top Selling Products</h3>
                            <a href="<?php echo url('admin/products.php'); ?>" class="btn btn-sm btn-outline">Manage Products</a>
                        </div>
                        <div class="widget-content">
                            <?php if (!empty($topProducts)): ?>
                                <div class="top-products-list">
                                    <?php foreach ($topProducts as $product): ?>
                                        <div class="product-item">
                                            <div class="product-info">
                                                <strong><?php echo escapeOutput($product['name']); ?></strong>
                                                <small>SKU: <?php echo escapeOutput($product['sku']); ?></small>
                                            </div>
                                            <div class="product-stats">
                                                <div class="stat">
                                                    <span class="label">Sold:</span>
                                                    <span class="value"><?php echo $product['total_sold']; ?></span>
                                                </div>
                                                <div class="stat">
                                                    <span class="label">Revenue:</span>
                                                    <span class="value"><?php echo $product['formatted_revenue']; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="no-data">No sales data available.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="dashboard-widget">
                        <div class="widget-header">
                            <h3>Quick Actions</h3>
                        </div>
                        <div class="widget-content">
                            <div class="quick-actions">
                                <a href="<?php echo url('admin/products.php?action=create'); ?>" class="quick-action">
                                    <div class="action-icon">➕</div>
                                    <div class="action-label">Add Product</div>
                                </a>
                                
                                <a href="<?php echo url('admin/categories.php?action=create'); ?>" class="quick-action">
                                    <div class="action-icon">📁</div>
                                    <div class="action-label">Add Category</div>
                                </a>
                                
                                <a href="<?php echo url('admin/orders.php?status=pending'); ?>" class="quick-action">
                                    <div class="action-icon">⏳</div>
                                    <div class="action-label">Pending Orders</div>
                                </a>
                                
                                <a href="<?php echo url('admin/users.php'); ?>" class="quick-action">
                                    <div class="action-icon">👤</div>
                                    <div class="action-label">Manage Users</div>
                                </a>
                                
                                <a href="<?php echo url('admin/reports.php'); ?>" class="quick-action">
                                    <div class="action-icon">📈</div>
                                    <div class="action-label">View Reports</div>
                                </a>
                                
                                <a href="<?php echo url('admin/settings.php'); ?>" class="quick-action">
                                    <div class="action-icon">⚙️</div>
                                    <div class="action-label">Settings</div>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- System Status -->
                    <div class="dashboard-widget">
                        <div class="widget-header">
                            <h3>System Status</h3>
                        </div>
                        <div class="widget-content">
                            <div class="status-list">
                                <div class="status-item">
                                    <span class="status-indicator status-good"></span>
                                    <span class="status-label">Database Connection</span>
                                    <span class="status-value">Online</span>
                                </div>
                                
                                <div class="status-item">
                                    <span class="status-indicator status-good"></span>
                                    <span class="status-label">Payment System</span>
                                    <span class="status-value">Stub Mode</span>
                                </div>
                                
                                <div class="status-item">
                                    <span class="status-indicator status-good"></span>
                                    <span class="status-label">Email Service</span>
                                    <span class="status-value">Stub Mode</span>
                                </div>
                                
                                <div class="status-item">
                                    <span class="status-indicator <?php echo ($productStats['out_of_stock_products'] ?? 0) > 0 ? 'status-warning' : 'status-good'; ?>"></span>
                                    <span class="status-label">Inventory</span>
                                    <span class="status-value">
                                        <?php if (($productStats['out_of_stock_products'] ?? 0) > 0): ?>
                                            <?php echo $productStats['out_of_stock_products']; ?> out of stock
                                        <?php else: ?>
                                            All in stock
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="<?php echo url('assets/js/admin.js'); ?>"></script>
</body>
</html>