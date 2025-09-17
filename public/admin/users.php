<?php
/**
 * Admin Users Management
 * 
 * This page provides complete user management functionality including
 * user listing, role management, user details, and account operations.
 * Includes search, filtering, and user statistics for customer management.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';
require_once __DIR__ . '/../../src/services/OrderService.php';

// Require admin access
requireAdmin();

$userModel = new User();
$orderService = new OrderService();

$action = $_GET['action'] ?? 'list';
$userId = (int)($_GET['id'] ?? 0);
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
            case 'update_role':
                $role = sanitizeInput($_POST['role']);
                
                if (!in_array($role, ['user', 'admin'])) {
                    throw new Exception('Invalid role specified.');
                }
                
                $userModel->updateUserRole($userId, $role);
                $success = 'User role updated successfully!';
                break;
                
            case 'create_user':
                $userData = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email']),
                    'password' => $_POST['password'],
                    'role' => sanitizeInput($_POST['role'] ?? 'user')
                ];
                
                $user = $userModel->createUser($userData);
                $success = 'User created successfully!';
                $action = 'list';
                break;
                
            case 'update_profile':
                $profileData = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email'])
                ];
                
                $userModel->updateProfile($userId, $profileData);
                $success = 'User profile updated successfully!';
                break;
                
            case 'reset_password':
                $newPassword = $_POST['new_password'];
                
                if (!validatePassword($newPassword)) {
                    throw new Exception('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.');
                }
                
                $userModel->updatePassword($userId, $newPassword);
                $success = 'Password reset successfully!';
                break;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data based on action
switch ($action) {
    case 'view':
        $user = $userModel->find($userId);
        if (!$user) {
            $error = 'User not found.';
            $action = 'list';
        } else {
            // Get user statistics
            $userStats = $userModel->getUserStats($userId);
            $userOrders = $orderService->getUserOrders($userId, 1, 10);
        }
        break;
        
    case 'create':
        // Just show the form
        break;
        
    case 'list':
    default:
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = sanitizeInput($_GET['search'] ?? '');
        $role = sanitizeInput($_GET['role'] ?? '');
        
        $users = $userModel->getAllUsers($page, 20, $search);
        
        // Filter by role if specified
        if ($role && isset($users['data'])) {
            $users['data'] = array_filter($users['data'], function($user) use ($role) {
                return $user['role'] === $role;
            });
        }
        break;
}

$pageTitle = 'Users Management';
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
                    <!-- Users List -->
                    <div class="page-header">
                        <h1>Users</h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/users.php?action=create'); ?>" class="btn btn-primary">
                                Add User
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
                                <input type="text" name="search" placeholder="Search users..." 
                                       value="<?php echo escapeOutput($search); ?>" class="form-control">
                            </div>
                            
                            <div class="filter-group">
                                <select name="role" class="form-control">
                                    <option value="">All Roles</option>
                                    <option value="user" <?php echo $role === 'user' ? 'selected' : ''; ?>>Users</option>
                                    <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Administrators</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-secondary">Filter</button>
                            <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline">Clear</a>
                        </form>
                    </div>
                    
                    <!-- Users Table -->
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($users['data'])): ?>
                                    <?php foreach ($users['data'] as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td>
                                                <strong><?php echo escapeOutput($user['name']); ?></strong>
                                            </td>
                                            <td><?php echo escapeOutput($user['email']); ?></td>
                                            <td>
                                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($user['updated_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="<?php echo url("admin/users.php?action=view&id={$user['id']}"); ?>" 
                                                       class="btn btn-sm btn-outline">View</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="no-data">No users found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if (isset($users['total_pages']) && $users['total_pages'] > 1): ?>
                        <div class="pagination">
                            <?php if ($users['has_prev']): ?>
                                <a href="?page=<?php echo $users['page'] - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role); ?>" 
                                   class="btn btn-outline">Previous</a>
                            <?php endif; ?>
                            
                            <span class="pagination-info">
                                Page <?php echo $users['page']; ?> of <?php echo $users['total_pages']; ?>
                                (<?php echo $users['total']; ?> total users)
                            </span>
                            
                            <?php if ($users['has_next']): ?>
                                <a href="?page=<?php echo $users['page'] + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role); ?>" 
                                   class="btn btn-outline">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php elseif ($action === 'create'): ?>
                    <!-- Create User Form -->
                    <div class="page-header">
                        <h1>Add User</h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline">
                                Back to Users
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="admin-form">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="create_user">
                        
                        <div class="form-section">
                            <h3>User Information</h3>
                            
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" id="name" name="name" required class="form-control"
                                       value="<?php echo escapeOutput($_POST['name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" required class="form-control"
                                       value="<?php echo escapeOutput($_POST['email'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password *</label>
                                <input type="password" id="password" name="password" required class="form-control"
                                       minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
                                <small>Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="role">Role *</label>
                                <select id="role" name="role" required class="form-control">
                                    <option value="user">User</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create User</button>
                            <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                    
                <?php elseif ($action === 'view' && isset($user)): ?>
                    <!-- User Details -->
                    <div class="page-header">
                        <h1><?php echo escapeOutput($user['name']); ?></h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline">
                                Back to Users
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo escapeOutput($success); ?></div>
                    <?php endif; ?>
                    
                    <div class="user-details-grid">
                        <!-- User Information -->
                        <div class="user-info-card">
                            <h3>User Information</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>User ID:</label>
                                    <span><?php echo $user['id']; ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Name:</label>
                                    <span><?php echo escapeOutput($user['name']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Email:</label>
                                    <span><?php echo escapeOutput($user['email']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Role:</label>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <label>Joined:</label>
                                    <span><?php echo date('F j, Y g:i A', strtotime($user['created_at'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Last Updated:</label>
                                    <span><?php echo date('F j, Y g:i A', strtotime($user['updated_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- User Statistics -->
                        <div class="user-stats-card">
                            <h3>User Statistics</h3>
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $userStats['order_count']; ?></div>
                                    <div class="stat-label">Total Orders</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo formatPrice($userStats['total_spent']); ?></div>
                                    <div class="stat-label">Total Spent</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value">
                                        <?php echo $userStats['last_order_date'] ? date('M j, Y', strtotime($userStats['last_order_date'])) : 'Never'; ?>
                                    </div>
                                    <div class="stat-label">Last Order</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Orders -->
                        <div class="user-orders-card">
                            <h3>Recent Orders</h3>
                            <?php if (!empty($userOrders['data'])): ?>
                                <div class="orders-list">
                                    <?php foreach ($userOrders['data'] as $order): ?>
                                        <div class="order-item">
                                            <div class="order-info">
                                                <strong>
                                                    <a href="<?php echo url("admin/orders.php?action=view&id={$order['id']}"); ?>">
                                                        <?php echo escapeOutput($order['order_number']); ?>
                                                    </a>
                                                </strong>
                                                <span class="order-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                                            </div>
                                            <div class="order-details">
                                                <span class="order-total"><?php echo $order['formatted_total']; ?></span>
                                                <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                                    <?php echo escapeOutput($order['status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <?php if ($userOrders['total'] > count($userOrders['data'])): ?>
                                    <div class="view-all-orders">
                                        <a href="<?php echo url("admin/orders.php?search={$user['email']}"); ?>" class="btn btn-outline btn-sm">
                                            View All Orders (<?php echo $userOrders['total']; ?>)
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="no-data">No orders found for this user.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- User Actions -->
                        <div class="user-actions-card">
                            <h3>User Actions</h3>
                            
                            <!-- Update Profile -->
                            <form method="POST" class="action-form">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="form-group">
                                    <label for="name">Name:</label>
                                    <input type="text" id="name" name="name" class="form-control"
                                           value="<?php echo escapeOutput($user['name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email:</label>
                                    <input type="email" id="email" name="email" class="form-control"
                                           value="<?php echo escapeOutput($user['email']); ?>" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </form>
                            
                            <!-- Update Role -->
                            <form method="POST" class="action-form">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="update_role">
                                
                                <div class="form-group">
                                    <label for="role">Role:</label>
                                    <select id="role" name="role" class="form-control">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-secondary">Update Role</button>
                            </form>
                            
                            <!-- Reset Password -->
                            <form method="POST" class="action-form"
                                  onsubmit="return confirm('Are you sure you want to reset this user\'s password?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="reset_password">
                                
                                <div class="form-group">
                                    <label for="new_password">New Password:</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control"
                                           minlength="<?php echo PASSWORD_MIN_LENGTH; ?>" required>
                                </div>
                                
                                <button type="submit" class="btn btn-warning">Reset Password</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="<?php echo url('assets/js/admin.js'); ?>"></script>
</body>
</html>