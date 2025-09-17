<?php

class CategoryService {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getAllCategories() {
        $stmt = $this->pdo->query("
            SELECT * FROM categories 
            WHERE is_active = 1 
            ORDER BY sort_order ASC, name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getMainCategories($limit = null) {
        $sql = "
            SELECT * FROM categories 
            WHERE parent_id IS NULL AND is_active = 1 
            ORDER BY sort_order ASC, name ASC
        ";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategoryById($id) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM categories 
            WHERE id = ? AND is_active = 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getCategoryBySlug($slug) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM categories 
            WHERE slug = ? AND is_active = 1
        ");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getSubcategories($parentId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM categories 
            WHERE parent_id = ? AND is_active = 1 
            ORDER BY sort_order ASC, name ASC
        ");
        $stmt->execute([$parentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategoryTree() {
        $categories = $this->getAllCategories();
        return $this->buildTree($categories);
    }
    
    private function buildTree($categories, $parentId = null) {
        $tree = [];
        
        foreach ($categories as $category) {
            if ($category['parent_id'] == $parentId) {
                $category['children'] = $this->buildTree($categories, $category['id']);
                $tree[] = $category;
            }
        }
        
        return $tree;
    }
    
    public function getCategoryPath($categoryId) {
        $path = [];
        $currentId = $categoryId;
        
        while ($currentId) {
            $category = $this->getCategoryById($currentId);
            if ($category) {
                array_unshift($path, $category);
                $currentId = $category['parent_id'];
            } else {
                break;
            }
        }
        
        return $path;
    }
    
    public function getCategoriesWithProductCount() {
        $stmt = $this->pdo->query("
            SELECT c.*, COUNT(p.id) as product_count
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY c.sort_order ASC, c.name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function createCategory($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO categories (name, slug, description, parent_id, image, sort_order, is_active, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $slug = $data['slug'] ?: $this->generateSlug($data['name']);
        
        return $stmt->execute([
            $data['name'],
            $slug,
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['image'] ?? null,
            $data['sort_order'] ?? 0,
            $data['is_active'] ?? 1
        ]);
    }
    
    public function updateCategory($id, $data) {
        $stmt = $this->pdo->prepare("
            UPDATE categories 
            SET name = ?, slug = ?, description = ?, parent_id = ?, 
                image = ?, sort_order = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $slug = $data['slug'] ?: $this->generateSlug($data['name']);
        
        return $stmt->execute([
            $data['name'],
            $slug,
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['image'] ?? null,
            $data['sort_order'] ?? 0,
            $data['is_active'] ?? 1,
            $id
        ]);
    }
    
    public function deleteCategory($id) {
        // Check if category has products
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        $productCount = $stmt->fetchColumn();
        
        if ($productCount > 0) {
            throw new Exception("Cannot delete category with existing products");
        }
        
        // Check if category has subcategories
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = ?");
        $stmt->execute([$id]);
        $subcategoryCount = $stmt->fetchColumn();
        
        if ($subcategoryCount > 0) {
            throw new Exception("Cannot delete category with subcategories");
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function toggleStatus($id) {
        $stmt = $this->pdo->prepare("
            UPDATE categories 
            SET is_active = NOT is_active, updated_at = NOW() 
            WHERE id = ?
        ");
        return $stmt->execute([$id]);
    }
    
    private function generateSlug($name) {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Check if slug exists and make it unique
        $originalSlug = $slug;
        $counter = 1;
        
        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    private function slugExists($slug) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetchColumn() > 0;
    }
    
    public function reorderCategories($orders) {
        $this->pdo->beginTransaction();
        
        try {
            foreach ($orders as $id => $order) {
                $stmt = $this->pdo->prepare("
                    UPDATE categories 
                    SET sort_order = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$order, $id]);
            }
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    public function searchCategories($query) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM categories 
            WHERE (name LIKE ? OR description LIKE ?) 
            AND is_active = 1
            ORDER BY name ASC
        ");
        $searchTerm = '%' . $query . '%';
        $stmt->execute([$searchTerm, $searchTerm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}