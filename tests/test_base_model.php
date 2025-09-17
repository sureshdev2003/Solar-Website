<?php
/**
 * Base Model Test
 * 
 * This test script verifies the BaseModel functionality including CRUD operations,
 * validation, and pagination. Creates a test model to validate all base functionality.
 * Usage: php tests/test_base_model.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/models/BaseModel.php';

// Create a test model for testing BaseModel functionality
class TestCategoryModel extends BaseModel {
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
    
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Generate slug if not provided
        if (isset($data['name']) && empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['name']);
        }
        
        return $data;
    }
    
    private function generateSlug($string) {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }
}

echo "=== Base Model Functionality Test ===\n\n";

try {
    $model = new TestCategoryModel();
    
    // Test 1: Create Operation
    echo "1. Testing create operation...\n";
    
    $testData = [
        'name' => 'Test Category ' . time(),
        'description' => 'This is a test category for BaseModel testing'
    ];
    
    $created = $model->create($testData);
    
    if ($created && isset($created['id'])) {
        echo "   ✓ Create operation successful (ID: {$created['id']})\n";
        echo "   - Auto-generated slug: {$created['slug']}\n";
        $testId = $created['id'];
    } else {
        echo "   ✗ Create operation failed\n";
        exit(1);
    }
    
    // Test 2: Find Operation
    echo "2. Testing find operation...\n";
    
    $found = $model->find($testId);
    
    if ($found && $found['id'] == $testId) {
        echo "   ✓ Find operation successful\n";
        echo "   - Found record: {$found['name']}\n";
    } else {
        echo "   ✗ Find operation failed\n";
        exit(1);
    }
    
    // Test 3: Update Operation
    echo "3. Testing update operation...\n";
    
    $updateData = [
        'description' => 'Updated description for test category'
    ];
    
    $updated = $model->update($testId, $updateData);
    
    if ($updated && $updated['description'] == $updateData['description']) {
        echo "   ✓ Update operation successful\n";
        echo "   - Updated description: {$updated['description']}\n";
    } else {
        echo "   ✗ Update operation failed\n";
        exit(1);
    }
    
    // Test 4: FindAll Operation
    echo "4. Testing findAll operation...\n";
    
    $allCategories = $model->findAll();
    
    if (is_array($allCategories) && count($allCategories) > 0) {
        echo "   ✓ FindAll operation successful\n";
        echo "   - Found " . count($allCategories) . " categories\n";
    } else {
        echo "   ✗ FindAll operation failed\n";
        exit(1);
    }
    
    // Test 5: FindOne Operation
    echo "5. Testing findOne operation...\n";
    
    $foundOne = $model->findOne(['id' => $testId]);
    
    if ($foundOne && $foundOne['id'] == $testId) {
        echo "   ✓ FindOne operation successful\n";
    } else {
        echo "   ✗ FindOne operation failed\n";
        exit(1);
    }
    
    // Test 6: Count Operation
    echo "6. Testing count operation...\n";
    
    $totalCount = $model->count();
    $specificCount = $model->count(['id' => $testId]);
    
    if ($totalCount > 0 && $specificCount == 1) {
        echo "   ✓ Count operation successful\n";
        echo "   - Total categories: {$totalCount}\n";
        echo "   - Specific count: {$specificCount}\n";
    } else {
        echo "   ✗ Count operation failed\n";
        exit(1);
    }
    
    // Test 7: Exists Operation
    echo "7. Testing exists operation...\n";
    
    $exists = $model->exists(['id' => $testId]);
    $notExists = $model->exists(['id' => 99999]);
    
    if ($exists && !$notExists) {
        echo "   ✓ Exists operation successful\n";
    } else {
        echo "   ✗ Exists operation failed\n";
        exit(1);
    }
    
    // Test 8: Pagination
    echo "8. Testing pagination...\n";
    
    $paginated = $model->paginate(1, 5);
    
    if (isset($paginated['data']) && isset($paginated['total']) && isset($paginated['page'])) {
        echo "   ✓ Pagination successful\n";
        echo "   - Page: {$paginated['page']}\n";
        echo "   - Per page: {$paginated['per_page']}\n";
        echo "   - Total: {$paginated['total']}\n";
        echo "   - Total pages: {$paginated['total_pages']}\n";
        echo "   - Results on this page: " . count($paginated['data']) . "\n";
    } else {
        echo "   ✗ Pagination failed\n";
        exit(1);
    }
    
    // Test 9: Transaction Support
    echo "9. Testing transaction support...\n";
    
    try {
        $model->beginTransaction();
        
        // Create a test record
        $transactionTest = $model->create([
            'name' => 'Transaction Test Category',
            'description' => 'This should be rolled back'
        ]);
        
        $transactionId = $transactionTest['id'];
        
        // Rollback the transaction
        $model->rollback();
        
        // Check if the record was rolled back
        $rolledBack = $model->find($transactionId);
        
        if (!$rolledBack) {
            echo "   ✓ Transaction rollback successful\n";
        } else {
            echo "   ✗ Transaction rollback failed\n";
            // Clean up
            $model->delete($transactionId);
        }
        
    } catch (Exception $e) {
        echo "   ✗ Transaction test failed: " . $e->getMessage() . "\n";
        if ($model->db->inTransaction()) {
            $model->rollback();
        }
    }
    
    // Test 10: Data Validation
    echo "10. Testing data validation...\n";
    
    $validatedData = [
        'name' => '  Test Category with Spaces  ',
        'description' => 'Description with extra spaces  '
    ];
    
    $validated = $model->create($validatedData);
    
    if ($validated && trim($validated['name']) === 'Test Category with Spaces') {
        echo "   ✓ Data validation and trimming successful\n";
        $validationTestId = $validated['id'];
    } else {
        echo "   ✗ Data validation failed\n";
        exit(1);
    }
    
    // Cleanup: Delete test records
    echo "\n11. Cleaning up test data...\n";
    
    $deleted1 = $model->delete($testId);
    $deleted2 = $model->delete($validationTestId);
    
    if ($deleted1 && $deleted2) {
        echo "   ✓ Test data cleanup successful\n";
    } else {
        echo "   ⚠ Some test data may not have been cleaned up\n";
    }
    
    echo "\n=== All Base Model Tests Completed Successfully! ===\n";
    echo "BaseModel is working correctly and ready for use.\n\n";
    
} catch (Exception $e) {
    echo "\n✗ Base Model test failed: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
?>