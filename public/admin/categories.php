<?php
/**
 * Admin Categories Management
 * 
 * This page provides complete category management functionality including
 * hierarchical category structure, category CRUD operations, and category
 * organization. Supports parent-child relationships and category tree management.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../src/models/Category.php';

// Require admin access
requireAdmin();

$categoryModel = new Category();

$action = $_GET['action'] ?? 'list';
$categoryId = (int)($_GET['id'] ?? 0);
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
                $categoryData = [
                    'name' => sanitizeInput($_POST['name']),
                    'slug' => sanitizeInput($_POST['slug'] ?? ''),
                    'description' => sanitizeInput($_POST['description']),
                    'parent_id' => !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null
                ];
                
                $category = $categoryModel->createCategory($categoryData);
                $success = 'Category created successfully!';
                $action = 'list';
                break;
                
            case 'update':
                $categoryData = [
                    'name' => sanitizeInput($_POST['name']),
                    'slug' => sanitizeInput($_POST['slug']),
                    'description' => sanitizeInput($_POST['description']),
                    'parent_id' => !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null
                ];
                
                $categoryModel->updateCategory($categoryId, $categoryData);
                $success = 'Category updated successfully!';
                $action = 'list';
                break;
                
            case 'delete':
                $categoryModel->deleteCategory($categoryId);
                $success = 'Category deleted successfully!';
                $action = 'list';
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
        $allCategories = $categoryModel->getFlatCategoryList();
        if ($action === 'edit') {
            $category = $categoryModel->getCategoryWithStats($categoryId);
            if (!$category) {
                $error = 'Category not found.';
                $action = 'list';
            } else {
                // Remove current category and its descendants from parent options
                $descendants = $categoryModel->getDescendantIds($categoryId);
                $excludeIds = array_merge([$categoryId], $descendants);
                
                $allCategories = array_filter($allCategories, function($cat) use ($excludeIds) {
                    return !in_array($cat['id'], $excludeIds);
                });
            }
        }
        break;
        
    case 'list':
    default:
        $categories = $categoryModel->getCategoryTree();
        break;
}

$pageTitle = 'Categories Management';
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
                    <!-- Categories List -->
                    <div class="page-header">
                        <h1>Categories</h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/categories.php?action=create'); ?>" class="btn btn-primary">
                                Add Category
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo escapeOutput($success); ?></div>
                    <?php endif; ?>
                    
                    <!-- Categories Tree -->
                    <div class="categories-tree">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <?php echo renderCategoryTree($category); ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-data">No categories found.</p>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($action === 'create' || $action === 'edit'): ?>
                    <!-- Category Form -->
                    <div class="page-header">
                        <h1><?php echo $action === 'create' ? 'Add Category' : 'Edit Category'; ?></h1>
                        <div class="page-actions">
                            <a href="<?php echo url('admin/categories.php'); ?>" class="btn btn-outline">
                                Back to Categories
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="admin-form">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
                        
                        <div class="form-section">
                            <h3>Category Information</h3>
                            
                            <div class="form-group">
                                <label for="name">Category Name *</label>
                                <input type="text" id="name" name="name" required class="form-control"
                                       value="<?php echo escapeOutput($category['name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="slug">URL Slug</label>
                                <input type="text" id="slug" name="slug" class="form-control"
                                       value="<?php echo escapeOutput($category['slug'] ?? ''); ?>"
                                       placeholder="Leave empty to auto-generate">
                                <small>Used in URLs. Leave empty to auto-generate from name.</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="parent_id">Parent Category</label>
                                <select id="parent_id" name="parent_id" class="form-control">
                                    <option value="">None (Root Category)</option>
                                    <?php foreach ($allCategories as $parentCategory): ?>
                                        <option value="<?php echo $parentCategory['id']; ?>"
                                                <?php echo ($category['parent_id'] ?? '') == $parentCategory['id'] ? 'selected' : ''; ?>>
                                            <?php echo escapeOutput($parentCategory['indent'] . $parentCategory['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="4" class="form-control"><?php echo escapeOutput($category['description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'create' ? 'Create Category' : 'Update Category'; ?>
                            </button>
                            <a href="<?php echo url('admin/categories.php'); ?>" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="<?php echo url('assets/js/admin.js'); ?>"></script>
</body>
</html>

<?php
/**
 * Render category tree recursively
 */
function renderCategoryTree($category, $level = 0) {
    $indent = str_repeat('  ', $level);
    $hasChildren = !empty($category['children']);
    
    $html = '<div class="category-item level-' . $level . '">';
    $html .= '<div class="category-header">';
    
    // Expand/collapse button for categories with children
    if ($hasChildren) {
        $html .= '<button class="expand-btn" onclick="toggleCategory(this)">▼</button>';
    } else {
        $html .= '<span class="expand-spacer"></span>';
    }
    
    $html .= '<div class="category-info">';
    $html .= '<strong>' . escapeOutput($category['name']) . '</strong>';
    $html .= '<span class="category-slug">/' . escapeOutput($category['slug']) . '</span>';
    $html .= '<span class="product-count">(' . $category['product_count'] . ' products)</span>';
    $html .= '</div>';
    
    $html .= '<div class="category-actions">';
    $html .= '<a href="' . url("admin/categories.php?action=edit&id={$category['id']}") . '" class="btn btn-sm btn-outline">Edit</a>';
    
    if ($category['product_count'] == 0 && empty($category['children'])) {
        $html .= '<form method="POST" class="inline-form" onsubmit="return confirm(\'Delete this category?\');">';
        $html .= csrfField();
        $html .= '<input type="hidden" name="action" value="delete">';
        $html .= '<input type="hidden" name="id" value="' . $category['id'] . '">';
        $html .= '<button type="submit" class="btn btn-sm btn-danger">Delete</button>';
        $html .= '</form>';
    }
    
    $html .= '</div>';
    $html .= '</div>';
    
    // Render children
    if ($hasChildren) {
        $html .= '<div class="category-children">';
        foreach ($category['children'] as $child) {
            $html .= renderCategoryTree($child, $level + 1);
        }
        $html .= '</div>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?>

<script>
function toggleCategory(button) {
    const categoryItem = button.closest('.category-item');
    const children = categoryItem.querySelector('.category-children');
    
    if (children) {
        if (children.style.display === 'none') {
            children.style.display = 'block';
            button.textContent = '▼';
        } else {
            children.style.display = 'none';
            button.textContent = '▶';
        }
    }
}

// Auto-generate slug from name
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            if (!slugInput.value || slugInput.dataset.autoGenerated) {
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                
                slugInput.value = slug;
                slugInput.dataset.autoGenerated = 'true';
            }
        });
        
        slugInput.addEventListener('input', function() {
            this.dataset.autoGenerated = 'false';
        });
    }
});
</script>