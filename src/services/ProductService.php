<?php
/**
 * Product Service
 * 
 * This service provides high-level product operations including catalog management,
 * search functionality, inventory operations, and business logic for product handling.
 * Coordinates between Product, Category, and ProductImage models.
 */

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/ProductImage.php';
require_once __DIR__ . '/../../includes/helpers.php';

class ProductService {
    private $productModel;
    private $categoryModel;
    private $imageModel;
    
    public function __construct() {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->imageModel = new ProductImage();
    }
    
    /**
     * Get product catalog with filtering and pagination
     */
    public function getCatalog($options = []) {
        $categorySlug = $options['category'] ?? null;
        $search = $options['search'] ?? null;
        $page = max(1, (int)($options['page'] ?? 1));
        $perPage = min(50, max(1, (int)($options['per_page'] ?? 12)));
        $sortBy = $options['sort_by'] ?? 'name';
        $sortOrder = $options['sort_order'] ?? 'ASC';
        $minPrice = $options['min_price'] ?? null;
        $maxPrice = $options['max_price'] ?? null;
        $inStockOnly = $options['in_stock_only'] ?? false;
        
        $result = [
            'products' => [],
            'category' => null,
            'breadcrumb' => [],
            'filters' => [
                'price_range' => ['min' => 0, 'max' => 0],
                'categories' => []
            ],
            'pagination' => [],
            'search_query' => $search
        ];
        
        // Handle category-based browsing
        if ($categorySlug && !$search) {
            $category = $this->categoryModel->findBySlug($categorySlug);
            if (!$category) {
                throw new Exception('Category not found.');
            }
            
            $result['category'] = $this->categoryModel->getCategoryWithStats($category['id']);
            $result['breadcrumb'] = $this->categoryModel->getBreadcrumb($category['id']);
            
            $catalogOptions = [
                'page' => $page,
                'per_page' => $perPage,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'in_stock_only' => $inStockOnly
            ];
            
            $productResults = $this->productModel->getProductsByCategory($category['id'], $catalogOptions);
            $result['products'] = $productResults['data'];
            $result['pagination'] = $this->formatPaginationData($productResults);
            
            // Get price range for this category
            $result['filters']['price_range'] = $this->productModel->getPriceRange($category['id']);
            
        } elseif ($search) {
            // Handle search
            $categoryId = null;
            if ($categorySlug) {
                $category = $this->categoryModel->findBySlug($categorySlug);
                if ($category) {
                    $categoryId = $category['id'];
                    $result['category'] = $this->categoryModel->getCategoryWithStats($category['id']);
                    $result['breadcrumb'] = $this->categoryModel->getBreadcrumb($category['id']);
                }
            }
            
            $searchOptions = [
                'page' => $page,
                'per_page' => $perPage,
                'category_id' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'in_stock_only' => $inStockOnly
            ];
            
            $searchResults = $this->productModel->searchProducts($search, $searchOptions);
            $result['products'] = $searchResults['data'];
            $result['pagination'] = $this->formatPaginationData($searchResults);
            
            // Get overall price range for search
            $result['filters']['price_range'] = $this->productModel->getPriceRange($categoryId);
            
        } else {
            // Show all products
            $searchOptions = [
                'page' => $page,
                'per_page' => $perPage,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'in_stock_only' => $inStockOnly
            ];
            
            $searchResults = $this->productModel->searchProducts('', $searchOptions);
            $result['products'] = $searchResults['data'];
            $result['pagination'] = $this->formatPaginationData($searchResults);
            $result['filters']['price_range'] = $this->productModel->getPriceRange();
        }
        
        // Get category filter options
        $result['filters']['categories'] = $this->categoryModel->getCategoryTree();
        
        return $result;
    }
    
    /**
     * Get product details with related products
     */
    public function getProductDetails($productId) {
        $product = $this->productModel->getProductDetails($productId);
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        // Get category breadcrumb
        $breadcrumb = $this->categoryModel->getBreadcrumb($product['category_id']);
        
        // Get related products
        $relatedProducts = $this->productModel->getRelatedProducts($productId, 4);
        
        // Get all product images
        $images = $this->imageModel->getProductImages($productId);
        
        return [
            'product' => $product,
            'breadcrumb' => $breadcrumb,
            'related_products' => $relatedProducts,
            'images' => $images,
            'image_stats' => $this->imageModel->getImageStats($productId)
        ];
    }
    
    /**
     * Get featured products for homepage
     */
    public function getFeaturedProducts($limit = 8) {
        return $this->productModel->getFeaturedProducts($limit);
    }
    
    /**
     * Get latest products for homepage
     */
    public function getLatestProducts($limit = 4) {
        return $this->productModel->getLatestProducts($limit);
    }
    
    /**
     * Get products by category for navigation
     */
    public function getProductsByCategory($categorySlug, $options = []) {
        $category = $this->categoryModel->findBySlug($categorySlug);
        if (!$category) {
            throw new Exception('Category not found.');
        }
        
        $products = $this->productModel->getProductsByCategory($category['id'], $options);
        
        return [
            'category' => $this->categoryModel->getCategoryWithStats($category['id']),
            'breadcrumb' => $this->categoryModel->getBreadcrumb($category['id']),
            'products' => $products['data'],
            'pagination' => $this->formatPaginationData($products)
        ];
    }
    
    /**
     * Search products with enhanced results
     */
    public function searchProducts($query, $options = []) {
        if (empty(trim($query))) {
            return $this->getCatalog($options);
        }
        
        $results = $this->productModel->searchProducts($query, $options);
        
        // Get search suggestions if no results
        $suggestions = [];
        if (empty($results['data'])) {
            $suggestions = $this->getSearchSuggestions($query);
        }
        
        return [
            'products' => $results['data'],
            'pagination' => $this->formatPaginationData($results),
            'query' => $query,
            'total_results' => $results['total'],
            'suggestions' => $suggestions
        ];
    }
    
    /**
     * Get search suggestions for failed searches
     */
    public function getSearchSuggestions($query) {
        // Simple suggestion logic - in production, you might use more sophisticated algorithms
        $words = explode(' ', strtolower($query));
        $suggestions = [];
        
        // Search for partial matches
        foreach ($words as $word) {
            if (strlen($word) >= 3) {
                $partialResults = $this->productModel->searchProducts($word, ['per_page' => 3]);
                if (!empty($partialResults['data'])) {
                    $suggestions[] = $word;
                }
            }
        }
        
        // Get popular categories as suggestions
        $popularCategories = $this->categoryModel->getPopularCategories(3);
        foreach ($popularCategories as $category) {
            $suggestions[] = $category['name'];
        }
        
        return array_unique($suggestions);
    }
    
    /**
     * Check product availability
     */
    public function checkAvailability($productId, $quantity = 1) {
        $product = $this->productModel->find($productId);
        if (!$product) {
            return [
                'available' => false,
                'reason' => 'Product not found',
                'max_quantity' => 0
            ];
        }
        
        if ($product['stock'] < $quantity) {
            return [
                'available' => false,
                'reason' => 'Insufficient stock',
                'max_quantity' => $product['stock'],
                'requested' => $quantity
            ];
        }
        
        return [
            'available' => true,
            'max_quantity' => $product['stock'],
            'requested' => $quantity
        ];
    }
    
    /**
     * Reserve product stock (for cart/order processing)
     */
    public function reserveStock($productId, $quantity) {
        $availability = $this->checkAvailability($productId, $quantity);
        
        if (!$availability['available']) {
            throw new Exception($availability['reason']);
        }
        
        // In a more complex system, you might implement actual stock reservation
        // For now, we'll just validate availability
        return true;
    }
    
    /**
     * Update product inventory
     */
    public function updateInventory($productId, $quantity, $operation = 'set') {
        return $this->productModel->updateStock($productId, $quantity, $operation);
    }
    
    /**
     * Get inventory alerts
     */
    public function getInventoryAlerts($lowStockThreshold = 5) {
        $lowStockProducts = $this->productModel->getLowStockProducts($lowStockThreshold);
        
        $alerts = [];
        foreach ($lowStockProducts as $product) {
            $alerts[] = [
                'type' => $product['stock'] == 0 ? 'out_of_stock' : 'low_stock',
                'product' => $product,
                'message' => $product['stock'] == 0 
                    ? "Product '{$product['name']}' is out of stock"
                    : "Product '{$product['name']}' has low stock ({$product['stock']} remaining)"
            ];
        }
        
        return $alerts;
    }
    
    /**
     * Get category navigation tree
     */
    public function getCategoryNavigation() {
        return $this->categoryModel->getCategoryTree();
    }
    
    /**
     * Get product statistics
     */
    public function getProductStats() {
        $stats = [];
        
        // Total products
        $stats['total_products'] = $this->productModel->count();
        
        // Products in stock
        $stats['in_stock_products'] = $this->productModel->count(['stock > 0']);
        
        // Out of stock products
        $stats['out_of_stock_products'] = $this->productModel->count(['stock' => 0]);
        
        // Low stock products
        $lowStockProducts = $this->productModel->getLowStockProducts(5);
        $stats['low_stock_products'] = count($lowStockProducts);
        
        // Total categories
        $stats['total_categories'] = $this->categoryModel->count();
        
        // Price range
        $priceRange = $this->productModel->getPriceRange();
        $stats['price_range'] = $priceRange;
        
        return $stats;
    }
    
    /**
     * Format pagination data for consistent output
     */
    private function formatPaginationData($results) {
        return [
            'current_page' => $results['page'],
            'per_page' => $results['per_page'],
            'total_items' => $results['total'],
            'total_pages' => $results['total_pages'],
            'has_previous' => $results['has_prev'],
            'has_next' => $results['has_next'],
            'previous_page' => $results['has_prev'] ? $results['page'] - 1 : null,
            'next_page' => $results['has_next'] ? $results['page'] + 1 : null
        ];
    }
    
    /**
     * Validate product data for creation/update
     */
    public function validateProductData($data, $isUpdate = false) {
        $errors = [];
        
        // Required fields for creation
        if (!$isUpdate) {
            if (empty($data['name'])) {
                $errors[] = 'Product name is required.';
            }
            
            if (empty($data['sku'])) {
                $errors[] = 'Product SKU is required.';
            }
            
            if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
                $errors[] = 'Valid product price is required.';
            }
            
            if (empty($data['category_id'])) {
                $errors[] = 'Product category is required.';
            }
        }
        
        // Validate fields if provided
        if (isset($data['name']) && empty(trim($data['name']))) {
            $errors[] = 'Product name cannot be empty.';
        }
        
        if (isset($data['sku']) && empty(trim($data['sku']))) {
            $errors[] = 'Product SKU cannot be empty.';
        }
        
        if (isset($data['price']) && (!is_numeric($data['price']) || $data['price'] < 0)) {
            $errors[] = 'Product price must be a valid positive number.';
        }
        
        if (isset($data['stock']) && (!is_numeric($data['stock']) || $data['stock'] < 0)) {
            $errors[] = 'Product stock must be a valid non-negative number.';
        }
        
        if (isset($data['weight']) && (!is_numeric($data['weight']) || $data['weight'] < 0)) {
            $errors[] = 'Product weight must be a valid non-negative number.';
        }
        
        if (isset($data['category_id'])) {
            if (!$this->categoryModel->find($data['category_id'])) {
                $errors[] = 'Selected category does not exist.';
            }
        }
        
        return $errors;
    }
}
?>