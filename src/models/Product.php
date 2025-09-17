<?php
/**
 * Product Model
 * 
 * This model handles product operations including catalog management, search functionality,
 * inventory tracking, and image management. Supports full-text search, filtering,
 * and relationship management with categories and images.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class Product extends BaseModel {
    
    protected function getTableName() {
        return 'products';
    }
    
    protected function getFillableFields() {
        return ['category_id', 'sku', 'name', 'description', 'price', 'stock', 'weight'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create a new product with validation
     */
    public function createProduct($data) {
        // Validate required fields
        if (empty($data['name'])) {
            throw new Exception('Product name is required.');
        }
        
        if (empty($data['sku'])) {
            throw new Exception('Product SKU is required.');
        }
        
        if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
            throw new Exception('Valid product price is required.');
        }
        
        if (empty($data['category_id'])) {
            throw new Exception('Product category is required.');
        }
        
        // Validate SKU uniqueness
        if ($this->skuExists($data['sku'])) {
            throw new Exception('Product SKU already exists.');
        }
        
        // Validate category exists
        $categoryModel = new Category();
        if (!$categoryModel->find($data['category_id'])) {
            throw new Exception('Selected category does not exist.');
        }
        
        // Set default values
        if (!isset($data['stock'])) {
            $data['stock'] = 0;
        }
        
        if (!isset($data['weight'])) {
            $data['weight'] = 0;
        }
        
        return $this->create($data);
    }
    
    /**
     * Update product with validation
     */
    public function updateProduct($id, $data) {
        $product = $this->find($id);
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        // Validate SKU uniqueness if changed
        if (isset($data['sku']) && $data['sku'] !== $product['sku']) {
            if ($this->skuExists($data['sku'])) {
                throw new Exception('Product SKU already exists.');
            }
        }
        
        // Validate category if changed
        if (isset($data['category_id']) && $data['category_id'] !== $product['category_id']) {
            $categoryModel = new Category();
            if (!$categoryModel->find($data['category_id'])) {
                throw new Exception('Selected category does not exist.');
            }
        }
        
        // Validate price
        if (isset($data['price']) && (!is_numeric($data['price']) || $data['price'] < 0)) {
            throw new Exception('Valid product price is required.');
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * Find product by SKU
     */
    public function findBySku($sku) {
        return $this->findOne(['sku' => $sku]);
    }
    
    /**
     * Get product with full details including category and images
     */
    public function getProductDetails($id) {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = ?";
        
        $product = $this->db->fetch($sql, [$id]);
        
        if ($product) {
            $product['images'] = $this->getProductImages($id);
            $product['in_stock'] = $product['stock'] > 0;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return $product;
    }
    
    /**
     * Get products by category with pagination and filtering
     */
    public function getProductsByCategory($categoryId, $options = []) {
        $page = $options['page'] ?? 1;
        $perPage = $options['per_page'] ?? 12;
        $sortBy = $options['sort_by'] ?? 'name';
        $sortOrder = $options['sort_order'] ?? 'ASC';
        $minPrice = $options['min_price'] ?? null;
        $maxPrice = $options['max_price'] ?? null;
        $inStockOnly = $options['in_stock_only'] ?? false;
        
        // Get category and its descendants
        $categoryModel = new Category();
        $categoryIds = array_merge([$categoryId], $categoryModel->getDescendantIds($categoryId));
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        
        // Category filter
        $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
        $whereConditions[] = "p.category_id IN ({$placeholders})";
        $params = array_merge($params, $categoryIds);
        
        // Price filters
        if ($minPrice !== null) {
            $whereConditions[] = "p.price >= ?";
            $params[] = $minPrice;
        }
        
        if ($maxPrice !== null) {
            $whereConditions[] = "p.price <= ?";
            $params[] = $maxPrice;
        }
        
        // Stock filter
        if ($inStockOnly) {
            $whereConditions[] = "p.stock > 0";
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Validate sort options
        $allowedSortFields = ['name', 'price', 'created_at', 'stock'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'name';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count 
                     FROM {$this->table} p 
                     WHERE {$whereClause}";
        
        $totalCount = $this->db->fetch($countSql, $params)['count'];
        
        // Get paginated results
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE {$whereClause} 
                ORDER BY p.{$sortBy} {$sortOrder} 
                LIMIT {$perPage} OFFSET {$offset}";
        
        $products = $this->db->fetchAll($sql, $params);
        
        // Add additional data to each product
        foreach ($products as &$product) {
            $product['images'] = $this->getProductImages($product['id']);
            $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
            $product['in_stock'] = $product['stock'] > 0;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return [
            'data' => $products,
            'total' => (int)$totalCount,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalCount / $perPage),
            'has_next' => $page < ceil($totalCount / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Search products with full-text search
     */
    public function searchProducts($query, $options = []) {
        $page = $options['page'] ?? 1;
        $perPage = $options['per_page'] ?? 12;
        $categoryId = $options['category_id'] ?? null;
        $minPrice = $options['min_price'] ?? null;
        $maxPrice = $options['max_price'] ?? null;
        $inStockOnly = $options['in_stock_only'] ?? false;
        
        $whereConditions = [];
        $params = [];
        
        // Search query
        if (!empty($query)) {
            $whereConditions[] = "(MATCH(p.name, p.description) AGAINST(? IN NATURAL LANGUAGE MODE) OR p.sku LIKE ?)";
            $params[] = $query;
            $params[] = "%{$query}%";
        }
        
        // Category filter
        if ($categoryId) {
            $categoryModel = new Category();
            $categoryIds = array_merge([$categoryId], $categoryModel->getDescendantIds($categoryId));
            $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
            $whereConditions[] = "p.category_id IN ({$placeholders})";
            $params = array_merge($params, $categoryIds);
        }
        
        // Price filters
        if ($minPrice !== null) {
            $whereConditions[] = "p.price >= ?";
            $params[] = $minPrice;
        }
        
        if ($maxPrice !== null) {
            $whereConditions[] = "p.price <= ?";
            $params[] = $maxPrice;
        }
        
        // Stock filter
        if ($inStockOnly) {
            $whereConditions[] = "p.stock > 0";
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count 
                     FROM {$this->table} p 
                     {$whereClause}";
        
        $totalCount = $this->db->fetch($countSql, $params)['count'];
        
        // Get paginated results with relevance scoring
        $offset = ($page - 1) * $perPage;
        
        $orderBy = !empty($query) 
            ? "ORDER BY MATCH(p.name, p.description) AGAINST(? IN NATURAL LANGUAGE MODE) DESC, p.name ASC"
            : "ORDER BY p.name ASC";
        
        $orderParams = !empty($query) ? [$query] : [];
        
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                {$whereClause} 
                {$orderBy} 
                LIMIT {$perPage} OFFSET {$offset}";
        
        $searchParams = array_merge($params, $orderParams);
        $products = $this->db->fetchAll($sql, $searchParams);
        
        // Add additional data to each product
        foreach ($products as &$product) {
            $product['images'] = $this->getProductImages($product['id']);
            $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
            $product['in_stock'] = $product['stock'] > 0;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return [
            'data' => $products,
            'total' => (int)$totalCount,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalCount / $perPage),
            'has_next' => $page < ceil($totalCount / $perPage),
            'has_prev' => $page > 1,
            'query' => $query
        ];
    }
    
    /**
     * Get featured products
     */
    public function getFeaturedProducts($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.stock > 0 AND p.is_featured = 1
                ORDER BY p.created_at DESC 
                LIMIT ?";
        
        $products = $this->db->fetchAll($sql, [$limit]);
        
        foreach ($products as &$product) {
            $product['images'] = $this->getProductImages($product['id']);
            $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
            $product['in_stock'] = $product['stock'] > 0;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return $products;
    }
    
    /**
     * Get latest products
     */
    public function getLatestProducts($limit = 4) {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.stock > 0 
                ORDER BY p.created_at DESC 
                LIMIT ?";
        
        $products = $this->db->fetchAll($sql, [$limit]);
        
        foreach ($products as &$product) {
            $product['images'] = $this->getProductImages($product['id']);
            $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
            $product['in_stock'] = $product['stock'] > 0;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return $products;
    }
    
    /**
     * Get related products based on category
     */
    public function getRelatedProducts($productId, $limit = 4) {
        $product = $this->find($productId);
        if (!$product) {
            return [];
        }
        
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = ? AND p.id != ? AND p.stock > 0 
                ORDER BY RAND() 
                LIMIT ?";
        
        $products = $this->db->fetchAll($sql, [$product['category_id'], $productId, $limit]);
        
        foreach ($products as &$relatedProduct) {
            $relatedProduct['images'] = $this->getProductImages($relatedProduct['id']);
            $relatedProduct['primary_image'] = !empty($relatedProduct['images']) ? $relatedProduct['images'][0] : null;
            $relatedProduct['in_stock'] = $relatedProduct['stock'] > 0;
            $relatedProduct['formatted_price'] = formatPrice($relatedProduct['price']);
        }
        
        return $products;
    }
    
    /**
     * Update product stock
     */
    public function updateStock($productId, $quantity, $operation = 'set') {
        $product = $this->find($productId);
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        switch ($operation) {
            case 'add':
                $newStock = $product['stock'] + $quantity;
                break;
            case 'subtract':
                $newStock = $product['stock'] - $quantity;
                break;
            case 'set':
            default:
                $newStock = $quantity;
                break;
        }
        
        if ($newStock < 0) {
            throw new Exception('Stock cannot be negative.');
        }
        
        return $this->update($productId, ['stock' => $newStock]);
    }
    
    /**
     * Check if product is in stock
     */
    public function isInStock($productId, $quantity = 1) {
        $product = $this->find($productId);
        return $product && $product['stock'] >= $quantity;
    }
    
    /**
     * Get low stock products
     */
    public function getLowStockProducts($threshold = 5) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM {$this->table} p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.stock <= ? AND p.stock >= 0 
                ORDER BY p.stock ASC, p.name ASC";
        
        return $this->db->fetchAll($sql, [$threshold]);
    }
    
    /**
     * Get product images
     */
    public function getProductImages($productId) {
        $sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY position ASC, id ASC";
        return $this->db->fetchAll($sql, [$productId]);
    }
    
    /**
     * Add product image
     */
    public function addProductImage($productId, $imageData) {
        if (!$this->find($productId)) {
            throw new Exception('Product not found.');
        }
        
        $sql = "INSERT INTO product_images (product_id, url, alt, position) VALUES (?, ?, ?, ?)";
        return $this->db->insert($sql, [
            $productId,
            $imageData['url'],
            $imageData['alt'] ?? '',
            $imageData['position'] ?? 0
        ]);
    }
    
    /**
     * Remove product image
     */
    public function removeProductImage($imageId) {
        $sql = "DELETE FROM product_images WHERE id = ?";
        return $this->db->delete($sql, [$imageId]);
    }
    
    /**
     * Get price range for category
     */
    public function getPriceRange($categoryId = null) {
        if ($categoryId) {
            $categoryModel = new Category();
            $categoryIds = array_merge([$categoryId], $categoryModel->getDescendantIds($categoryId));
            $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
            $sql = "SELECT MIN(price) as min_price, MAX(price) as max_price 
                    FROM {$this->table} 
                    WHERE category_id IN ({$placeholders})";
            $result = $this->db->fetch($sql, $categoryIds);
        } else {
            $sql = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM {$this->table}";
            $result = $this->db->fetch($sql);
        }
        
        return [
            'min' => (float)($result['min_price'] ?? 0),
            'max' => (float)($result['max_price'] ?? 0)
        ];
    }
    
    /**
     * Check if SKU exists
     */
    private function skuExists($sku, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE sku = ?";
        $params = [$sku];
        
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }
    
    /**
     * Validate product data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate name
        if (isset($data['name']) && empty(trim($data['name']))) {
            throw new Exception('Product name cannot be empty.');
        }
        
        // Validate SKU
        if (isset($data['sku']) && empty(trim($data['sku']))) {
            throw new Exception('Product SKU cannot be empty.');
        }
        
        // Validate price
        if (isset($data['price'])) {
            if (!is_numeric($data['price']) || $data['price'] < 0) {
                throw new Exception('Product price must be a valid positive number.');
            }
            $data['price'] = round($data['price'], 2);
        }
        
        // Validate stock
        if (isset($data['stock'])) {
            if (!is_numeric($data['stock']) || $data['stock'] < 0) {
                throw new Exception('Product stock must be a valid non-negative number.');
            }
            $data['stock'] = (int)$data['stock'];
        }
        
        // Validate weight
        if (isset($data['weight'])) {
            if (!is_numeric($data['weight']) || $data['weight'] < 0) {
                throw new Exception('Product weight must be a valid non-negative number.');
            }
            $data['weight'] = round($data['weight'], 2);
        }
        
        return $data;
    }
}
?>