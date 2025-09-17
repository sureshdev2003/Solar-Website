<?php
/**
 * Category Model
 * 
 * This model handles product category operations including hierarchical structure,
 * slug generation, and category tree management. Supports parent-child relationships
 * and provides methods for category navigation and product filtering.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class Category extends BaseModel {
    
    protected function getTableName() {
        return 'categories';
    }
    
    protected function getFillableFields() {
        return ['name', 'slug', 'description', 'parent_id'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create a new category with automatic slug generation
     */
    public function createCategory($data) {
        // Validate required fields
        if (empty($data['name'])) {
            throw new Exception('Category name is required.');
        }
        
        // Generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        } else {
            // Validate provided slug
            $data['slug'] = generateSlug($data['slug']);
            if ($this->slugExists($data['slug'])) {
                throw new Exception('Category slug already exists.');
            }
        }
        
        // Validate parent category if specified
        if (!empty($data['parent_id'])) {
            if (!$this->find($data['parent_id'])) {
                throw new Exception('Parent category does not exist.');
            }
        }
        
        return $this->create($data);
    }
    
    /**
     * Update category with slug validation
     */
    public function updateCategory($id, $data) {
        $category = $this->find($id);
        if (!$category) {
            throw new Exception('Category not found.');
        }
        
        // Handle slug update
        if (isset($data['slug'])) {
            $data['slug'] = generateSlug($data['slug']);
            if ($data['slug'] !== $category['slug'] && $this->slugExists($data['slug'])) {
                throw new Exception('Category slug already exists.');
            }
        }
        
        // Handle name update (regenerate slug if needed)
        if (isset($data['name']) && !isset($data['slug'])) {
            $newSlug = $this->generateUniqueSlug($data['name'], $id);
            if ($newSlug !== $category['slug']) {
                $data['slug'] = $newSlug;
            }
        }
        
        // Validate parent category
        if (isset($data['parent_id'])) {
            if (!empty($data['parent_id'])) {
                if (!$this->find($data['parent_id'])) {
                    throw new Exception('Parent category does not exist.');
                }
                
                // Prevent circular reference
                if ($this->wouldCreateCircularReference($id, $data['parent_id'])) {
                    throw new Exception('Cannot set parent category - would create circular reference.');
                }
            }
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * Find category by slug
     */
    public function findBySlug($slug) {
        return $this->findOne(['slug' => $slug]);
    }
    
    /**
     * Get all root categories (no parent)
     */
    public function getRootCategories() {
        return $this->findAll(['parent_id' => null], 'name ASC');
    }
    
    /**
     * Get child categories of a parent
     */
    public function getChildCategories($parentId) {
        return $this->findAll(['parent_id' => $parentId], 'name ASC');
    }
    
    /**
     * Get category tree structure
     */
    public function getCategoryTree($parentId = null, $level = 0) {
        $categories = $parentId === null 
            ? $this->getRootCategories() 
            : $this->getChildCategories($parentId);
        
        $tree = [];
        
        foreach ($categories as $category) {
            $category['level'] = $level;
            $category['children'] = $this->getCategoryTree($category['id'], $level + 1);
            $category['has_children'] = !empty($category['children']);
            $category['product_count'] = $this->getProductCount($category['id']);
            $tree[] = $category;
        }
        
        return $tree;
    }
    
    /**
     * Get flat category list with hierarchy indicators
     */
    public function getFlatCategoryList($parentId = null, $level = 0, &$result = []) {
        $categories = $parentId === null 
            ? $this->getRootCategories() 
            : $this->getChildCategories($parentId);
        
        foreach ($categories as $category) {
            $category['level'] = $level;
            $category['indent'] = str_repeat('— ', $level);
            $category['product_count'] = $this->getProductCount($category['id']);
            $result[] = $category;
            
            // Recursively add children
            $this->getFlatCategoryList($category['id'], $level + 1, $result);
        }
        
        return $result;
    }
    
    /**
     * Get category breadcrumb path
     */
    public function getBreadcrumb($categoryId) {
        $breadcrumb = [];
        $category = $this->find($categoryId);
        
        while ($category) {
            array_unshift($breadcrumb, $category);
            $category = $category['parent_id'] ? $this->find($category['parent_id']) : null;
        }
        
        return $breadcrumb;
    }
    
    /**
     * Get all descendant category IDs
     */
    public function getDescendantIds($categoryId) {
        $descendants = [];
        $children = $this->getChildCategories($categoryId);
        
        foreach ($children as $child) {
            $descendants[] = $child['id'];
            $descendants = array_merge($descendants, $this->getDescendantIds($child['id']));
        }
        
        return $descendants;
    }
    
    /**
     * Get category with product count
     */
    public function getCategoryWithStats($id) {
        $category = $this->find($id);
        if (!$category) {
            return null;
        }
        
        $category['product_count'] = $this->getProductCount($id);
        $category['direct_product_count'] = $this->getProductCount($id, false);
        $category['child_categories'] = $this->getChildCategories($id);
        $category['parent_category'] = $category['parent_id'] ? $this->find($category['parent_id']) : null;
        
        return $category;
    }
    
    /**
     * Get product count for category
     */
    public function getProductCount($categoryId, $includeChildren = true) {
        if ($includeChildren) {
            $categoryIds = array_merge([$categoryId], $this->getDescendantIds($categoryId));
            $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
            $sql = "SELECT COUNT(*) as count FROM products WHERE category_id IN ({$placeholders})";
            $result = $this->db->fetch($sql, $categoryIds);
        } else {
            $sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
            $result = $this->db->fetch($sql, [$categoryId]);
        }
        
        return (int)$result['count'];
    }
    
    /**
     * Search categories by name
     */
    public function searchCategories($query, $limit = 10) {
        $searchTerm = "%{$query}%";
        $sql = "SELECT * FROM {$this->table} 
                WHERE name LIKE ? OR description LIKE ? 
                ORDER BY name ASC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Get popular categories based on product count
     */
    public function getPopularCategories($limit = 5) {
        $sql = "SELECT c.*, COUNT(p.id) as product_count 
                FROM {$this->table} c 
                LEFT JOIN products p ON c.id = p.category_id 
                GROUP BY c.id 
                HAVING product_count > 0 
                ORDER BY product_count DESC, c.name ASC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Delete category with validation
     */
    public function deleteCategory($id) {
        $category = $this->find($id);
        if (!$category) {
            throw new Exception('Category not found.');
        }
        
        // Check if category has products
        $productCount = $this->getProductCount($id, false);
        if ($productCount > 0) {
            throw new Exception('Cannot delete category with products. Please move or delete products first.');
        }
        
        // Check if category has child categories
        $childCategories = $this->getChildCategories($id);
        if (!empty($childCategories)) {
            throw new Exception('Cannot delete category with child categories. Please delete or move child categories first.');
        }
        
        return $this->delete($id);
    }
    
    /**
     * Move category to new parent
     */
    public function moveCategory($id, $newParentId = null) {
        if ($newParentId !== null) {
            if (!$this->find($newParentId)) {
                throw new Exception('New parent category does not exist.');
            }
            
            if ($this->wouldCreateCircularReference($id, $newParentId)) {
                throw new Exception('Cannot move category - would create circular reference.');
            }
        }
        
        return $this->update($id, ['parent_id' => $newParentId]);
    }
    
    /**
     * Generate unique slug for category
     */
    private function generateUniqueSlug($name, $excludeId = null) {
        $baseSlug = generateSlug($name);
        $slug = $baseSlug;
        $counter = 1;
        
        while ($this->slugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    /**
     * Check if slug exists
     */
    private function slugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE slug = ?";
        $params = [$slug];
        
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }
    
    /**
     * Check if setting parent would create circular reference
     */
    private function wouldCreateCircularReference($categoryId, $parentId) {
        if ($categoryId == $parentId) {
            return true;
        }
        
        $descendants = $this->getDescendantIds($categoryId);
        return in_array($parentId, $descendants);
    }
    
    /**
     * Validate category data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate name
        if (isset($data['name']) && empty(trim($data['name']))) {
            throw new Exception('Category name cannot be empty.');
        }
        
        // Validate slug format
        if (isset($data['slug'])) {
            $data['slug'] = generateSlug($data['slug']);
            if (empty($data['slug'])) {
                throw new Exception('Invalid category slug.');
            }
        }
        
        // Validate parent_id
        if (isset($data['parent_id']) && !empty($data['parent_id'])) {
            if (!is_numeric($data['parent_id']) || $data['parent_id'] <= 0) {
                throw new Exception('Invalid parent category ID.');
            }
        }
        
        return $data;
    }
}
?>