<?php
/**
 * User Model
 * 
 * This model handles user data operations including registration, authentication,
 * and profile management. Includes password hashing, email validation, and role management.
 * Required for user authentication and authorization throughout the application.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class User extends BaseModel {
    protected $hidden = ['password_hash'];
    
    protected function getTableName() {
        return 'users';
    }
    
    protected function getFillableFields() {
        return ['name', 'email', 'password_hash', 'role'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create a new user with password hashing
     */
    public function createUser($data) {
        // Validate required fields
        if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
            throw new Exception('Name, email, and password are required.');
        }
        
        // Validate email format
        if (!validateEmail($data['email'])) {
            throw new Exception('Invalid email format.');
        }
        
        // Validate password strength
        if (!validatePassword($data['password'])) {
            throw new Exception('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.');
        }
        
        // Check if email already exists
        if ($this->findByEmail($data['email'])) {
            throw new Exception('Email address is already registered.');
        }
        
        // Hash password
        $data['password_hash'] = hashPassword($data['password']);
        unset($data['password']);
        
        // Set default role if not specified
        if (empty($data['role'])) {
            $data['role'] = 'user';
        }
        
        return $this->create($data);
    }
    
    /**
     * Find user by email address
     */
    public function findByEmail($email) {
        return $this->findOne(['email' => $email]);
    }
    
    /**
     * Authenticate user with email and password
     */
    public function authenticate($email, $password) {
        if (empty($email) || empty($password)) {
            return false;
        }
        
        // Find user with password hash (bypass hidden fields)
        $sql = "SELECT * FROM {$this->table} WHERE email = ?";
        $user = $this->db->fetch($sql, [$email]);
        
        if (!$user) {
            return false;
        }
        
        // Verify password
        if (!verifyPassword($password, $user['password_hash'])) {
            return false;
        }
        
        // Remove password hash from returned data
        unset($user['password_hash']);
        return $user;
    }
    
    /**
     * Update user password
     */
    public function updatePassword($userId, $newPassword) {
        if (!validatePassword($newPassword)) {
            throw new Exception('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.');
        }
        
        $passwordHash = hashPassword($newPassword);
        
        $sql = "UPDATE {$this->table} SET password_hash = ?, updated_at = ? WHERE id = ?";
        return $this->db->update($sql, [$passwordHash, date('Y-m-d H:i:s'), $userId]);
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole($userId, $role) {
        $user = $this->find($userId);
        return $user && $user['role'] === $role;
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin($userId) {
        return $this->hasRole($userId, 'admin');
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        // Remove sensitive fields that shouldn't be updated via profile
        $allowedFields = ['name', 'email'];
        $data = array_intersect_key($data, array_flip($allowedFields));
        
        // Validate email if provided
        if (isset($data['email'])) {
            if (!validateEmail($data['email'])) {
                throw new Exception('Invalid email format.');
            }
            
            // Check if email is already taken by another user
            $existingUser = $this->findByEmail($data['email']);
            if ($existingUser && $existingUser['id'] != $userId) {
                throw new Exception('Email address is already in use.');
            }
        }
        
        return $this->update($userId, $data);
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats($userId) {
        $stats = [];
        
        // Get order count and total spent
        $orderStats = $this->db->fetch(
            "SELECT COUNT(*) as order_count, COALESCE(SUM(total), 0) as total_spent 
             FROM orders WHERE user_id = ?",
            [$userId]
        );
        
        $stats['order_count'] = (int)$orderStats['order_count'];
        $stats['total_spent'] = (float)$orderStats['total_spent'];
        
        // Get last order date
        $lastOrder = $this->db->fetch(
            "SELECT created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [$userId]
        );
        
        $stats['last_order_date'] = $lastOrder ? $lastOrder['created_at'] : null;
        
        return $stats;
    }
    
    /**
     * Create password reset token
     */
    public function createPasswordResetToken($email) {
        $user = $this->findByEmail($email);
        if (!$user) {
            throw new Exception('No account found with that email address.');
        }
        
        // Generate secure token
        $token = generateRandomString(64);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Delete any existing tokens for this user
        $this->db->delete("DELETE FROM password_resets WHERE user_id = ?", [$user['id']]);
        
        // Insert new token
        $this->db->insert(
            "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)",
            [$user['id'], $token, $expiresAt]
        );
        
        return [
            'token' => $token,
            'user' => $user,
            'expires_at' => $expiresAt
        ];
    }
    
    /**
     * Validate password reset token
     */
    public function validatePasswordResetToken($token) {
        $reset = $this->db->fetch(
            "SELECT pr.*, u.email, u.name 
             FROM password_resets pr 
             JOIN users u ON pr.user_id = u.id 
             WHERE pr.token = ? AND pr.expires_at > NOW()",
            [$token]
        );
        
        return $reset ?: false;
    }
    
    /**
     * Reset password using token
     */
    public function resetPassword($token, $newPassword) {
        $reset = $this->validatePasswordResetToken($token);
        if (!$reset) {
            throw new Exception('Invalid or expired reset token.');
        }
        
        // Update password
        $this->updatePassword($reset['user_id'], $newPassword);
        
        // Delete used token
        $this->db->delete("DELETE FROM password_resets WHERE token = ?", [$token]);
        
        return true;
    }
    
    /**
     * Get all users with pagination (admin only)
     */
    public function getAllUsers($page = 1, $perPage = 20, $search = '') {
        $conditions = [];
        $params = [];
        
        if (!empty($search)) {
            $conditions[] = "(name LIKE ? OR email LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        $sql = "SELECT id, name, email, role, created_at, updated_at FROM {$this->table}";
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count FROM {$this->table}";
        if (!empty($conditions)) {
            $countSql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $totalCount = $this->db->fetch($countSql, $params)['count'];
        
        // Get paginated results
        $offset = ($page - 1) * $perPage;
        $sql .= " LIMIT {$perPage} OFFSET {$offset}";
        
        $users = $this->db->fetchAll($sql, $params);
        
        return [
            'data' => $users,
            'total' => (int)$totalCount,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalCount / $perPage),
            'has_next' => $page < ceil($totalCount / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Update user role (admin only)
     */
    public function updateUserRole($userId, $role) {
        $allowedRoles = ['user', 'admin'];
        
        if (!in_array($role, $allowedRoles)) {
            throw new Exception('Invalid role specified.');
        }
        
        return $this->update($userId, ['role' => $role]);
    }
    
    /**
     * Validate user data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate email format
        if (isset($data['email']) && !validateEmail($data['email'])) {
            throw new Exception('Invalid email format.');
        }
        
        // Validate role
        if (isset($data['role']) && !in_array($data['role'], ['user', 'admin'])) {
            throw new Exception('Invalid role specified.');
        }
        
        return $data;
    }
}
?>