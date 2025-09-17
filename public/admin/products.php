<?php
/**
 * Admin Products Management
 * 
 * This page provides complete product management functionality including
 * product listing, creation, editing, deletion, and image management.
 * Includes search, filtering, and bulk operations for efficient management.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../src/models/Product.php';
require_once __DIR__ . '/../../src/models/Category.php';
require_once __DIR__ . '/../../src/models/ProductImage.php';
require_once __DIR__ . '/../../src/services/ProductService.php';

// Require admin access
requireAdmin();

$productModel = new Product();
$categoryModel = new Category();
$imageModel = new ProductImage();
$productService = new ProductService();

$action = $_GET['action'] ?? 'list';
$productId = (int)($_GET['id'] ?? 0);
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
            case 'create':
                $productData = [
                    'category_id' => (int)$_POST['category_id'],
                    'sku' => sanitizeInput($_POST['sku']),
                    'name' => sanitizeInput($_POST['name']),
                    'description' => sanitizeInput($_POST['description']),
                    'price' => (float)$_POST['price'],
                    'stock' => (int)$_POST['stock'],
                    'weight' => (float)($_POST['weight'] ?? 0)
                ];
                
                $product = $productModel->createProduct($productData);
                
                // Handle image uploads
                if (!empty($_FILES['images']['name'][0])) {
                    foreach ($_FILES['images']['name'] as $index => $filename) {
                        if (!empty($filename)) {
                            $imageFile = [
                                'name' => $_FILES['images']['name'][$index],
                                'type' => $_FILES['images']['type'][$index],
                                'tmp_name' => $_FILES['images']['tmp_name'][$index],
                                'error' => $_FILES['images']['error'][$index],
                                'size' => $_FILES['images']['size'][$index]
                            ];
                            
                            $alt = sanitizeInput($_POST['image_alts'][$index] ?? '');
                            $imageModel->uploadImage($product['id'], $imageFile, $alt);
                        }
                    }
                }
                
                $success = 'Product created successfully!';
                $action = 'list';
                break;
                
            case 'update':
                $productData = [
                    'category_id' => (int)$_POST['category_id'],
                    'sku' => sanitizeInput($_POST['sku']),
                    'name' => sanitizeInput($_POST['name']),
                    'description' => sanitizeInput($_POST['description']),
                    'price' => (float)$_POST['price'],
                    'stock' => (int)$_POST['stock'],
                    'weight' => (float)($_POST['weight'] ?? 0)
                ];
                
                $productModel->updateProduct($productId, $productData);
                
                // Handle new image uploads
                if (!empty($_FILES['images']['name'][0])) {
                    foreach ($_FILES['images']['name'] as $index => $filename) {
                        if (!empty($filename)) {
                            $imageFile = [
                                'name' => $_FILES['images']['name'][$index],
                                'type' => $_FILES['images']['type'][$index],
                                'tmp_name' => $_FILES['images']['tmp_name'][$index],
                                'error' => $_FILES['images']['error'][$index],
                                'size' => $_FILES['images']['size'][$index]
                            ];
                            
                            $alt = sanitizeInput($_POST['image_alts'][$index] ?? '');
                            $imageModel->uploadImage($productId, $imageFile, $alt);
                        }
                    }
                }
                
                $success = 'Product updated successfully!';
                $action = 'list';
                break;
                
            case 'delete':
                $productModel->delete($productId);
                $success = 'Product deleted successfully!';
                $action = 'list';
                break;
                
            case 'delete_image':
                $imageId = (int)$_POST['image_id'];
                $imageModel->deleteImage($imageId);
                $success = 'Image deleted successfully!';
                break;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data based on action
switch ($action) {
    case 'create':
    case 'edit':
        $categories = $categoryModel->getFlatCategoryList();
        if ($action === 'edit') {
            $product = $productModel->getProductDetails($productId);
            if (!$product) {
                $error = 'Product not found.';
                $action = 'list';
            }
        }
        break;
        
    case 'list':
    default:
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = sanitizeInput($_GET['search'] ?? '');
        $categoryFilter = (int)($_GET['category'] ?? 0);
        $stockFilter = $_GET['stock'] ?? '';
        
        $options = [
            'page' => $page,
            'per_page' => 20,
            'search' => $search
        ];
        
        if ($categoryFilter) {
            $options['category_id'] = $categoryFilter;
        }
        
        if ($search) {
            $products = $productModel->searchProducts($search, $options);
        } else {
            // Get all products with filters
            $whereConditions = [];
            $params = [];
            
            if ($categoryFilter) {
                $whereConditions[] = 'category_id = ?';
                $params[] = $categoryFilter;
            }
            
            if ($stockFilter === 'low') {
                $whereConditions[] = 'stock <= 5 AND stock > 0';
            } elseif ($stockFilter === 'out') {
                $whereConditions[] = 'stock = 0';
            }
            
            $products = $productModel->paginate($page, 20, 
                !empty($whereConditions) ? array_combine(range(0, count($whereConditions) - 1), $whereConditions) : [], 
                'created_at DESC'
            );
            
            // Add product details
            foreach ($products['data'] as &$product) {
                $product['images'] = $productModel->getProductImages($product['id']);
                $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
                $product['formatted_price'] = formatPrice($product['price']);
            }
        }
        
        $categories = $categoryModel->findAll([], 'name ASC');
        break;
}

$pageTitle = 'Products Management';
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
                    <!-- Products List -->
                    <div class="page-header">
                        <h1>Products</h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/products.php?action=create'); ?>" class="btn btn-primary">
                                Add Product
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
                                <input type="text" name="search" placeholder="Search products..." 
                                       value="<?php echo escapeOutput($search); ?>" class="form-control">
                            </div>
                            
                            <div class="filter-group">
                                <select name="category" class="form-control">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>>
                                            <?php echo escapeOutput($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <select name="stock" class="form-control">
                                    <option value="">All Stock Levels</option>
                                    <option value="low" <?php echo $stockFilter === 'low' ? 'selected' : ''; ?>>Low Stock</option>
                                    <option value="out" <?php echo $stockFilter === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-secondary">Filter</button>
                            <a href="<?php echo url('admin/products.php'); ?>" class="btn btn-outline">Clear</a>
                        </form>
                    </div>
                    
                    <!-- Products Table -->
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($products['data'])): ?>
                                    <?php foreach ($products['data'] as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if ($product['primary_image']): ?>
                                                    <img src="<?php echo escapeOutput($product['primary_image']['url']); ?>" 
                                                         alt="<?php echo escapeOutput($product['name']); ?>" 
                                                         class="product-thumb">
                                                <?php else: ?>
                                                    <div class="no-image-thumb">No Image</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo escapeOutput($product['name']); ?></strong>
                                                <br>
                                                <small><?php echo escapeOutput(truncateText($product['description'], 50)); ?></small>
                                            </td>
                                            <td><?php echo escapeOutput($product['sku']); ?></td>
                                            <td><?php echo escapeOutput($product['category_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo $product['formatted_price']; ?></td>
                                            <td>
                                                <span class="stock-badge <?php echo $product['stock'] <= 0 ? 'out-of-stock' : ($product['stock'] <= 5 ? 'low-stock' : 'in-stock'); ?>">
                                                    <?php echo $product['stock']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($product['stock'] > 0): ?>
                                                    <span class="status-badge status-active">Active</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-inactive">Out of Stock</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="<?php echo url("admin/products.php?action=edit&id={$product['id']}"); ?>" 
                                                       class="btn btn-sm btn-outline">Edit</a>
                                                    
                                                    <form method="POST" class="inline-form" 
                                                          onsubmit="return confirm('Are you sure you want to delete this product?');">
                                                        <?php echo csrfField(); ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="no-data">No products found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if (isset($products['total_pages']) && $products['total_pages'] > 1): ?>
                        <div class="pagination">
                            <?php if ($products['has_prev']): ?>
                                <a href="?page=<?php echo $products['page'] - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $categoryFilter; ?>&stock=<?php echo $stockFilter; ?>" 
                                   class="btn btn-outline">Previous</a>
                            <?php endif; ?>
                            
                            <span class="pagination-info">
                                Page <?php echo $products['page']; ?> of <?php echo $products['total_pages']; ?>
                                (<?php echo $products['total']; ?> total products)
                            </span>
                            
                            <?php if ($products['has_next']): ?>
                                <a href="?page=<?php echo $products['page'] + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $categoryFilter; ?>&stock=<?php echo $stockFilter; ?>" 
                                   class="btn btn-outline">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php elseif ($action === 'create' || $action === 'edit'): ?>
                    <!-- Product Form -->
                    <div class="page-header">
                        <h1><?php echo $action === 'create' ? 'Add Product' : 'Edit Product'; ?></h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/products.php'); ?>" class="btn btn-outline">
                                Back to Products
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" class="admin-form">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
                        
                        <div class="form-grid">
                            <div class="form-section">
                                <h3>Product Information</h3>
                                
                                <div class="form-group">
                                    <label for="name">Product Name *</label>
                                    <input type="text" id="name" name="name" required class="form-control"
                                           value="<?php echo escapeOutput($product['name'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sku">SKU *</label>
                                    <input type="text" id="sku" name="sku" required class="form-control"
                                           value="<?php echo escapeOutput($product['sku'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="category_id">Category *</label>
                                    <select id="category_id" name="category_id" required class="form-control">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"
                                                    <?php echo ($product['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo escapeOutput($category['indent'] . $category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" rows="4" class="form-control"><?php echo escapeOutput($product['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3>Pricing & Inventory</h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="price">Price *</label>
                                        <input type="number" id="price" name="price" step="0.01" min="0" required class="form-control"
                                               value="<?php echo $product['price'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="stock">Stock Quantity *</label>
                                        <input type="number" id="stock" name="stock" min="0" required class="form-control"
                                               value="<?php echo $product['stock'] ?? ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="weight">Weight (lbs)</label>
                                    <input type="number" id="weight" name="weight" step="0.1" min="0" class="form-control"
                                           value="<?php echo $product['weight'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Images Section -->
                        <div class="form-section">
                            <h3>Product Images</h3>
                            
                            <?php if ($action === 'edit' && !empty($product['images'])): ?>
                                <div class="current-images">
                                    <h4>Current Images</h4>
                                    <div class="image-grid">
                                        <?php foreach ($product['images'] as $image): ?>
                                            <div class="image-item">
                                                <img src="<?php echo escapeOutput($image['url']); ?>" 
                                                     alt="<?php echo escapeOutput($image['alt']); ?>">
                                                <div class="image-actions">
                                                    <form method="POST" class="inline-form"
                                                          onsubmit="return confirm('Delete this image?');">
                                                        <?php echo csrfField(); ?>
                                                        <input type="hidden" name="action" value="delete_image">
                                                        <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="upload-section">
                                <h4>Add New Images</h4>
                                <div id="image-uploads">
                                    <div class="image-upload-row">
                                        <input type="file" name="images[]" accept="image/*" class="form-control">
                                        <input type="text" name="image_alts[]" placeholder="Alt text" class="form-control">
                                        <button type="button" class="btn btn-outline" onclick="addImageUpload()">Add More</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'create' ? 'Create Product' : 'Update Product'; ?>
                            </button>
                            <a href="<?php echo url('admin/products.php'); ?>" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        function addImageUpload() {
            const container = document.getElementById('image-uploads');
            const newRow = document.createElement('div');
            newRow.className = 'image-upload-row';
            newRow.innerHTML = `
                <input type="file" name="images[]" accept="image/*" class="form-control">
                <input type="text" name="image_alts[]" placeholder="Alt text" class="form-control">
                <button type="button" class="btn btn-danger" onclick="this.parentElement.remove()">Remove</button>
            `;
            container.appendChild(newRow);
        }
    </script>
    
    <script src="<?php echo url('assets/js/admin.js'); ?>"></script>
</body>
</html>