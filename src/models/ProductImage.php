<?php
/**
 * Product Image Model
 * 
 * This model handles product image operations including upload management,
 * image ordering, and file validation. Provides methods for image gallery
 * management and secure file handling.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class ProductImage extends BaseModel {
    
    protected function getTableName() {
        return 'product_images';
    }
    
    protected function getFillableFields() {
        return ['product_id', 'url', 'alt', 'position'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Add image to product
     */
    public function addImage($productId, $imageData) {
        // Validate product exists
        $productModel = new Product();
        if (!$productModel->find($productId)) {
            throw new Exception('Product not found.');
        }
        
        // Validate required fields
        if (empty($imageData['url'])) {
            throw new Exception('Image URL is required.');
        }
        
        // Set default position if not provided
        if (!isset($imageData['position'])) {
            $imageData['position'] = $this->getNextPosition($productId);
        }
        
        $data = [
            'product_id' => $productId,
            'url' => $imageData['url'],
            'alt' => $imageData['alt'] ?? '',
            'position' => $imageData['position']
        ];
        
        return $this->create($data);
    }
    
    /**
     * Update image data
     */
    public function updateImage($imageId, $data) {
        $image = $this->find($imageId);
        if (!$image) {
            throw new Exception('Image not found.');
        }
        
        // Don't allow changing product_id
        unset($data['product_id']);
        
        return $this->update($imageId, $data);
    }
    
    /**
     * Get all images for a product
     */
    public function getProductImages($productId) {
        return $this->findAll(['product_id' => $productId], 'position ASC, id ASC');
    }
    
    /**
     * Get primary image for product
     */
    public function getPrimaryImage($productId) {
        $images = $this->getProductImages($productId);
        return !empty($images) ? $images[0] : null;
    }
    
    /**
     * Reorder product images
     */
    public function reorderImages($productId, $imageOrder) {
        if (!is_array($imageOrder)) {
            throw new Exception('Image order must be an array.');
        }
        
        $this->beginTransaction();
        
        try {
            foreach ($imageOrder as $position => $imageId) {
                $image = $this->find($imageId);
                if (!$image || $image['product_id'] != $productId) {
                    throw new Exception('Invalid image ID in order list.');
                }
                
                $this->update($imageId, ['position' => $position]);
            }
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Delete image and clean up file
     */
    public function deleteImage($imageId) {
        $image = $this->find($imageId);
        if (!$image) {
            throw new Exception('Image not found.');
        }
        
        // Delete from database
        $deleted = $this->delete($imageId);
        
        if ($deleted) {
            // Clean up file if it exists and is in uploads directory
            $this->cleanupImageFile($image['url']);
            
            // Reorder remaining images
            $this->reorderRemainingImages($image['product_id']);
        }
        
        return $deleted;
    }
    
    /**
     * Delete all images for a product
     */
    public function deleteProductImages($productId) {
        $images = $this->getProductImages($productId);
        
        foreach ($images as $image) {
            $this->deleteImage($image['id']);
        }
        
        return true;
    }
    
    /**
     * Upload and process product image
     */
    public function uploadImage($productId, $uploadedFile, $alt = '') {
        // Validate file upload
        $errors = validateFileUpload($uploadedFile);
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }
        
        // Generate unique filename
        $filename = generateUniqueFileName($uploadedFile['name']);
        $uploadPath = UPLOAD_PATH . 'products/';
        
        // Create upload directory if it doesn't exist
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
        
        $fullPath = $uploadPath . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($uploadedFile['tmp_name'], $fullPath)) {
            throw new Exception('Failed to upload image file.');
        }
        
        // Create image record
        $imageData = [
            'url' => '/uploads/products/' . $filename,
            'alt' => $alt ?: pathinfo($uploadedFile['name'], PATHINFO_FILENAME)
        ];
        
        try {
            return $this->addImage($productId, $imageData);
        } catch (Exception $e) {
            // Clean up uploaded file if database insert fails
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            throw $e;
        }
    }
    
    /**
     * Get image statistics for product
     */
    public function getImageStats($productId) {
        $images = $this->getProductImages($productId);
        
        $stats = [
            'total_images' => count($images),
            'has_images' => count($images) > 0,
            'primary_image' => !empty($images) ? $images[0] : null,
            'image_urls' => array_column($images, 'url')
        ];
        
        return $stats;
    }
    
    /**
     * Validate image URL accessibility
     */
    public function validateImageUrl($url) {
        // Check if URL is accessible
        $headers = @get_headers($url);
        return $headers && strpos($headers[0], '200') !== false;
    }
    
    /**
     * Get images by position range
     */
    public function getImagesByPosition($productId, $startPosition = 0, $endPosition = null) {
        $sql = "SELECT * FROM {$this->table} WHERE product_id = ? AND position >= ?";
        $params = [$productId, $startPosition];
        
        if ($endPosition !== null) {
            $sql .= " AND position <= ?";
            $params[] = $endPosition;
        }
        
        $sql .= " ORDER BY position ASC, id ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Set image as primary (position 0)
     */
    public function setPrimaryImage($imageId) {
        $image = $this->find($imageId);
        if (!$image) {
            throw new Exception('Image not found.');
        }
        
        $this->beginTransaction();
        
        try {
            // Move all images down by 1 position
            $sql = "UPDATE {$this->table} SET position = position + 1 WHERE product_id = ?";
            $this->db->update($sql, [$image['product_id']]);
            
            // Set this image to position 0
            $this->update($imageId, ['position' => 0]);
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Get next available position for product
     */
    private function getNextPosition($productId) {
        $sql = "SELECT MAX(position) as max_position FROM {$this->table} WHERE product_id = ?";
        $result = $this->db->fetch($sql, [$productId]);
        
        return ($result['max_position'] ?? -1) + 1;
    }
    
    /**
     * Reorder remaining images after deletion
     */
    private function reorderRemainingImages($productId) {
        $images = $this->getProductImages($productId);
        
        foreach ($images as $index => $image) {
            if ($image['position'] != $index) {
                $this->update($image['id'], ['position' => $index]);
            }
        }
    }
    
    /**
     * Clean up image file from filesystem
     */
    private function cleanupImageFile($url) {
        // Only delete files in our uploads directory
        if (strpos($url, '/uploads/') === 0) {
            $filePath = ltrim($url, '/');
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }
    
    /**
     * Validate image data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate product_id
        if (isset($data['product_id'])) {
            if (!is_numeric($data['product_id']) || $data['product_id'] <= 0) {
                throw new Exception('Invalid product ID.');
            }
        }
        
        // Validate URL
        if (isset($data['url']) && empty(trim($data['url']))) {
            throw new Exception('Image URL cannot be empty.');
        }
        
        // Validate position
        if (isset($data['position'])) {
            if (!is_numeric($data['position']) || $data['position'] < 0) {
                throw new Exception('Image position must be a non-negative number.');
            }
            $data['position'] = (int)$data['position'];
        }
        
        return $data;
    }
}
?>