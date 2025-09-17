<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../src/services/ProductService.php';
require_once '../src/services/CategoryService.php';

$productService = new ProductService();
$categoryService = new CategoryService($pdo);

// Get filter parameters
$categorySlug = $_GET['category'] ?? null;
$search = $_GET['q'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$sortBy = $_GET['sort'] ?? 'name';
$minPrice = $_GET['min_price'] ?? null;
$maxPrice = $_GET['max_price'] ?? null;
$inStockOnly = isset($_GET['in_stock_only']);

// Get catalog data
try {
    $catalogData = $productService->getCatalog([
        'category' => $categorySlug,
        'search' => $search,
        'page' => $page,
        'per_page' => 12,
        'sort_by' => $sortBy,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
        'in_stock_only' => $inStockOnly
    ]);
    
    $products = $catalogData['products'];
    $category = $catalogData['category'];
    $breadcrumb = $catalogData['breadcrumb'];
    $pagination = $catalogData['pagination'];
    $filters = $catalogData['filters'];
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $products = [];
    $category = null;
    $breadcrumb = [];
    $pagination = [];
    $filters = ['price_range' => ['min' => 0, 'max' => 0], 'categories' => []];
}

$pageTitle = $search ? "Search Results for '$search'" : ($category ? $category['name'] : 'All Products');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Solar Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <?php include '../templates/header.php'; ?>

    <div class="container py-4">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Sidebar Filters -->
            <div class="col-lg-3 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" id="filterForm">
                            <?php if ($search): ?>
                            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            
                            <?php if ($categorySlug): ?>
                            <input type="hidden" name="category" value="<?php echo htmlspecialchars($categorySlug); ?>">
                            <?php endif; ?>

                            <!-- Price Range -->
                            <div class="mb-4">
                                <h6>Price Range</h6>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="number" class="form-control form-control-sm" 
                                               name="min_price" placeholder="Min" 
                                               value="<?php echo $minPrice; ?>" min="0" step="0.01">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" class="form-control form-control-sm" 
                                               name="max_price" placeholder="Max" 
                                               value="<?php echo $maxPrice; ?>" min="0" step="0.01">
                                    </div>
                                </div>
                                <?php if ($filters['price_range']['max'] > 0): ?>
                                <small class="text-muted">
                                    Range: $<?php echo number_format($filters['price_range']['min'], 2); ?> - 
                                    $<?php echo number_format($filters['price_range']['max'], 2); ?>
                                </small>
                                <?php endif; ?>
                            </div>

                            <!-- Stock Filter -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="in_stock_only" 
                                           id="inStockOnly" <?php echo $inStockOnly ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="inStockOnly">
                                        In Stock Only
                                    </label>
                                </div>
                            </div>

                            <!-- Categories -->
                            <?php if (!$categorySlug && !empty($filters['categories'])): ?>
                            <div class="mb-4">
                                <h6>Categories</h6>
                                <?php foreach ($filters['categories'] as $cat): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="category" 
                                           value="<?php echo $cat['slug']; ?>" id="cat_<?php echo $cat['id']; ?>">
                                    <label class="form-check-label" for="cat_<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            
                            <a href="products.php" class="btn btn-outline-secondary btn-sm w-100 mt-2">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Products -->
            <div class="col-lg-9">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-1"><?php echo $pageTitle; ?></h1>
                        <?php if (!empty($products)): ?>
                        <p class="text-muted mb-0">
                            Showing <?php echo count($products); ?> of <?php echo $pagination['total_items'] ?? 0; ?> products
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Sort Options -->
                    <div class="d-flex align-items-center">
                        <label class="me-2">Sort by:</label>
                        <select class="form-select form-select-sm" style="width: auto;" onchange="updateSort(this.value)">
                            <option value="name" <?php echo $sortBy === 'name' ? 'selected' : ''; ?>>Name</option>
                            <option value="price_asc" <?php echo $sortBy === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_desc" <?php echo $sortBy === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        </select>
                    </div>
                </div>

                <!-- Products Grid -->
                <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h4>No products found</h4>
                    <p class="text-muted">Try adjusting your search criteria or browse our categories.</p>
                    <a href="products.php" class="btn btn-primary">View All Products</a>
                </div>
                <?php else: ?>
                <div class="row">
                    <?php foreach ($products as $product): ?>
                    <div class="col-md-6 col-xl-4 mb-4">
                        <div class="card product-card h-100 border-0 shadow-sm">
                            <div class="position-relative">
                                <img src="<?php echo $product['primary_image']['image_url'] ?? 'assets/images/product-default.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="card-img-top product-image">
                                
                                <?php if ($product['stock'] <= 5 && $product['stock'] > 0): ?>
                                <span class="badge bg-warning position-absolute top-0 end-0 m-2">Low Stock</span>
                                <?php elseif ($product['stock'] == 0): ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-2">Out of Stock</span>
                                <?php endif; ?>
                                
                                <!-- Wishlist Button -->
                                <button class="btn btn-outline-light btn-sm position-absolute top-0 start-0 m-2" 
                                        onclick="toggleWishlist(<?php echo $product['id']; ?>)" 
                                        data-wishlist-id="<?php echo $product['id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                            </div>
                            
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h5>
                                
                                <p class="card-text text-muted flex-grow-1">
                                    <?php echo truncateText($product['description'], 100); ?>
                                </p>
                                
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="h5 text-primary mb-0">
                                            <?php echo formatPrice($product['price']); ?>
                                        </span>
                                        <small class="text-muted">
                                            Stock: <?php echo $product['stock']; ?>
                                        </small>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="product.php?id=<?php echo $product['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-2"></i>View Details
                                        </a>
                                        
                                        <?php if ($product['stock'] > 0): ?>
                                        <button class="btn btn-primary btn-sm add-to-cart" 
                                                data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-cart-plus me-2"></i>Add to Cart
                                        </button>
                                        <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled>
                                            <i class="fas fa-times me-2"></i>Out of Stock
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if (!empty($pagination) && $pagination['total_pages'] > 1): ?>
                <nav aria-label="Products pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_previous']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $pagination['previous_page']])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $pagination['next_page']])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../templates/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
    function updateSort(sortValue) {
        const url = new URL(window.location);
        url.searchParams.set('sort', sortValue);
        url.searchParams.set('page', '1'); // Reset to first page
        window.location.href = url.toString();
    }
    
    // Add to cart functionality
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartButtons = document.querySelectorAll('.add-to-cart');
        
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                SolarShop.addToCart(productId);
            });
        });
    });
    </script>
</body>
</html>