<?php
/**
 * Admin Orders Management
 * 
 * This page provides complete order management functionality including
 * order listing, status updates, order details, and customer management.
 * Includes filtering, search, and bulk operations for efficient order processing.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../src/services/OrderService.php';
require_once __DIR__ . '/../../src/models/Order.php';

// Require admin access
requireAdmin();

$orderService = new OrderService();
$orderModel = new Order();

$action = $_GET['action'] ?? 'list';
$orderId = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

// Handle form submissions
if (isPost()) {
    try {
        // Validate CSRF token
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        $postAction = $_POST['action'] ?? '';
        
        switch ($postAction) {
            case 'update_status':
                $status = sanitizeInput($_POST['status']);
                $trackingNumber = sanitizeInput($_POST['tracking_number'] ?? '');
                
                $result = $orderService->updateOrderStatus($orderId, $status, $trackingNumber ?: null);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = 'Failed to update order status.';
                }
                break;
                
            case 'cancel_order':
                $reason = sanitizeInput($_POST['reason'] ?? '');
                
                $result = $orderService->cancelOrder($orderId, null, $reason);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = 'Failed to cancel order.';
                }
                break;
                
            case 'process_refund':
                $amount = (float)($_POST['amount'] ?? 0);
                $reason = sanitizeInput($_POST['reason'] ?? '');
                
                $result = $orderService->processRefund($orderId, $amount > 0 ? $amount : null, $reason);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data based on action
switch ($action) {
    case 'view':
        $order = $orderService->getOrderDetails($orderId);
        if (!$order) {
            $error = 'Order not found.';
            $action = 'list';
        }
        break;
        
    case 'list':
    default:
        $page = max(1, (int)($_GET['page'] ?? 1));
        $status = sanitizeInput($_GET['status'] ?? '');
        $paymentStatus = sanitizeInput($_GET['payment_status'] ?? '');
        $search = sanitizeInput($_GET['search'] ?? '');
        $dateFrom = sanitizeInput($_GET['date_from'] ?? '');
        $dateTo = sanitizeInput($_GET['date_to'] ?? '');
        
        $filters = [];
        if ($status) $filters['status'] = $status;
        if ($paymentStatus) $filters['payment_status'] = $paymentStatus;
        if ($search) $filters['search'] = $search;
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        
        $orders = $orderService->getAllOrders($filters, $page, 20);
        break;
}

$pageTitle = 'Orders Management';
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
                <?php if ($action === 'list'): ?>
                    <!-- Orders List -->
                    <div class="page-header">
                        <h1>Orders</h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/reports.php'); ?>" class="btn btn-outline">
                                View Reports
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo escapeOutput($success); ?></div>
                    <?php endif; ?>
                    
                    <!-- Filters -->
                    <div class="filters-bar">
                        <form method="GET" class="filters-form">
                            <div class="filter-group">
                                <input type="text" name="search" placeholder="Search orders..." 
                                       value="<?php echo escapeOutput($search); ?>" class="form-control">
                            </div>
                            
                            <div class="filter-group">
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Processing" <?php echo $status === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="Shipped" <?php echo $status === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                    <option value="Delivered" <?php echo $status === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="Cancelled" <?php echo $status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <select name="payment_status" class="form-control">
                                    <option value="">All Payment Status</option>
                                    <option value="Pending" <?php echo $paymentStatus === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Paid" <?php echo $paymentStatus === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="Failed" <?php echo $paymentStatus === 'Failed' ? 'selected' : ''; ?>>Failed</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <input type="date" name="date_from" value="<?php echo escapeOutput($dateFrom); ?>" class="form-control">
                            </div>
                            
                            <div class="filter-group">
                                <input type="date" name="date_to" value="<?php echo escapeOutput($dateTo); ?>" class="form-control">
                            </div>
                            
                            <button type="submit" class="btn btn-secondary">Filter</button>
                            <a href="<?php echo url('admin/orders.php'); ?>" class="btn btn-outline">Clear</a>
                        </form>
                    </div>
                    
                    <!-- Orders Table -->
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders['data'])): ?>
                                    <?php foreach ($orders['data'] as $order): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo url("admin/orders.php?action=view&id={$order['id']}"); ?>" class="order-link">
                                                    <?php echo escapeOutput($order['order_number']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?php if ($order['customer_name']): ?>
                                                    <strong><?php echo escapeOutput($order['customer_name']); ?></strong><br>
                                                    <small><?php echo escapeOutput($order['customer_email']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">Guest Order</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $order['item_count']; ?> items</td>
                                            <td><?php echo $order['formatted_total']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                                    <?php echo escapeOutput($order['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge payment-<?php echo strtolower($order['payment_status']); ?>">
                                                    <?php echo escapeOutput($order['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="<?php echo url("admin/orders.php?action=view&id={$order['id']}"); ?>" 
                                                       class="btn btn-sm btn-outline">View</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="no-data">No orders found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if (isset($orders['total_pages']) && $orders['total_pages'] > 1): ?>
                        <div class="pagination">
                            <?php if ($orders['has_prev']): ?>
                                <a href="?page=<?php echo $orders['page'] - 1; ?>&status=<?php echo urlencode($status); ?>&payment_status=<?php echo urlencode($paymentStatus); ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                                   class="btn btn-outline">Previous</a>
                            <?php endif; ?>
                            
                            <span class="pagination-info">
                                Page <?php echo $orders['page']; ?> of <?php echo $orders['total_pages']; ?>
                                (<?php echo $orders['total']; ?> total orders)
                            </span>
                            
                            <?php if ($orders['has_next']): ?>
                                <a href="?page=<?php echo $orders['page'] + 1; ?>&status=<?php echo urlencode($status); ?>&payment_status=<?php echo urlencode($paymentStatus); ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                                   class="btn btn-outline">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php elseif ($action === 'view' && isset($order)): ?>
                    <!-- Order Details -->
                    <div class="page-header">
                        <h1>Order #<?php echo escapeOutput($order['order_number']); ?></h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/orders.php'); ?>" class="btn btn-outline">
                                Back to Orders
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo escapeOutput($success); ?></div>
                    <?php endif; ?>
                    
                    <div class="order-details-grid">
                        <!-- Order Information -->
                        <div class="order-info-card">
                            <h3>Order Information</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Order Number:</label>
                                    <span><?php echo escapeOutput($order['order_number']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Order Date:</label>
                                    <span><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Status:</label>
                                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo escapeOutput($order['status']); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <label>Payment Status:</label>
                                    <span class="status-badge payment-<?php echo strtolower($order['payment_status']); ?>">
                                        <?php echo escapeOutput($order['payment_status']); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <label>Total:</label>
                                    <span class="order-total"><?php echo $order['formatted_total']; ?></span>
                                </div>
                                <?php if ($order['tracking_number']): ?>
                                    <div class="info-item">
                                        <label>Tracking Number:</label>
                                        <span><?php echo escapeOutput($order['tracking_number']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Customer Information -->
                        <div class="customer-info-card">
                            <h3>Customer Information</h3>
                            <?php $address = $order['shipping_address']; ?>
                            <div class="address-info">
                                <strong><?php echo escapeOutput($address['name']); ?></strong><br>
                                <?php echo escapeOutput($address['address']); ?><br>
                                <?php if ($address['address2']): ?>
                                    <?php echo escapeOutput($address['address2']); ?><br>
                                <?php endif; ?>
                                <?php echo escapeOutput($address['city']); ?>, <?php echo escapeOutput($address['state']); ?> <?php echo escapeOutput($address['zip']); ?><br>
                                
                                <?php if ($address['phone']): ?>
                                    <strong>Phone:</strong> <?php echo escapeOutput($address['phone']); ?><br>
                                <?php endif; ?>
                                
                                <?php if ($address['email']): ?>
                                    <strong>Email:</strong> <?php echo escapeOutput($address['email']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Order Items -->
                        <div class="order-items-card">
                            <h3>Order Items</h3>
                            <div class="items-table">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>SKU</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($item['image_url']): ?>
                                                        <img src="<?php echo escapeOutput($item['image_url']); ?>" 
                                                             alt="<?php echo escapeOutput($item['name']); ?>" 
                                                             class="item-thumb">
                                                    <?php endif; ?>
                                                    <strong><?php echo escapeOutput($item['name']); ?></strong>
                                                </td>
                                                <td><?php echo escapeOutput($item['sku']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td><?php echo $item['formatted_unit_price']; ?></td>
                                                <td><?php echo $item['formatted_line_total']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4"><strong>Order Total:</strong></td>
                                            <td><strong><?php echo $order['formatted_total']; ?></strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Order Actions -->
                        <div class="order-actions-card">
                            <h3>Order Actions</h3>
                            
                            <!-- Update Status -->
                            <form method="POST" class="action-form">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="update_status">
                                
                                <div class="form-group">
                                    <label for="status">Update Status:</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="Pending" <?php echo $order['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Processing" <?php echo $order['status'] === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                        <option value="Shipped" <?php echo $order['status'] === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="Delivered" <?php echo $order['status'] === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="Cancelled" <?php echo $order['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="tracking_number">Tracking Number:</label>
                                    <input type="text" id="tracking_number" name="tracking_number" class="form-control"
                                           value="<?php echo escapeOutput($order['tracking_number'] ?? ''); ?>"
                                           placeholder="Enter tracking number">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Update Status</button>
                            </form>
                            
                            <!-- Cancel Order -->
                            <?php if (in_array($order['status'], ['Pending', 'Processing'])): ?>
                                <form method="POST" class="action-form" 
                                      onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="cancel_order">
                                    
                                    <div class="form-group">
                                        <label for="reason">Cancellation Reason:</label>
                                        <textarea id="reason" name="reason" class="form-control" rows="3"
                                                  placeholder="Enter reason for cancellation"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-danger">Cancel Order</button>
                                </form>
                            <?php endif; ?>
                            
                            <!-- Process Refund -->
                            <?php if ($order['payment_status'] === 'Paid'): ?>
                                <form method="POST" class="action-form"
                                      onsubmit="return confirm('Are you sure you want to process this refund?');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="process_refund">
                                    
                                    <div class="form-group">
                                        <label for="amount">Refund Amount:</label>
                                        <input type="number" id="amount" name="amount" step="0.01" min="0" 
                                               max="<?php echo $order['total']; ?>" class="form-control"
                                               placeholder="Leave empty for full refund">
                                        <small>Maximum: <?php echo $order['formatted_total']; ?></small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="refund_reason">Refund Reason:</label>
                                        <textarea id="refund_reason" name="reason" class="form-control" rows="3"
                                                  placeholder="Enter reason for refund"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning">Process Refund</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="<?php echo url('assets/js/admin.js'); ?>"></script>
</body>
</html>