<?php
/**
 * Authentication Service
 * 
 * This service handles user authentication, session management, and authorization.
 * Provides secure login/logout functionality, session validation, and role-based access control.
 * Required for user authentication flows and protecting admin areas.
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../../includes/helpers.php';

class AuthService {
    private $userModel;
    private $sessionKey = 'user';
    
    public function __construct() {
        $this->userModel = new User();
        
        // Configure secure session settings
        $this->configureSession();
    }
    
    /**
     * Configure secure session settings
     */
    private function configureSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Set secure session configuration
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', APP_ENV === 'production' ? 1 : 0);
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            
            session_start();
        }
    }
    
    /**
     * Authenticate user with email and password
     */
    public function login($email, $password, $rememberMe = false) {
        // Rate limiting check
        $clientIP = getClientIP();
        $rateLimitKey = 'login_' . $clientIP;
        
        if (!rateLimitCheck($rateLimitKey, 5, 300)) {
            throw new Exception('Too many login attempts. Please try again in 5 minutes.');
        }
        
        // Validate input
        if (empty($email) || empty($password)) {
            throw new Exception('Email and password are required.');
        }
        
        // Authenticate user
        $user = $this->userModel->authenticate($email, $password);
        
        if (!$user) {
            logMessage("Failed login attempt for email: {$email} from IP: {$clientIP}", 'warning');
            throw new Exception('Invalid email or password.');
        }
        
        // Create session
        $this->createUserSession($user);
        
        // Log successful login
        logMessage("Successful login for user ID: {$user['id']} ({$user['email']}) from IP: {$clientIP}", 'info');
        
        return $user;
    }
    
    /**
     * Register a new user
     */
    public function register($data) {
        // Rate limiting check
        $clientIP = getClientIP();
        $rateLimitKey = 'register_' . $clientIP;
        
        if (!rateLimitCheck($rateLimitKey, 3, 300)) {
            throw new Exception('Too many registration attempts. Please try again in 5 minutes.');
        }
        
        // Create user
        $user = $this->userModel->createUser($data);
        
        // Automatically log in the new user
        $this->createUserSession($user);
        
        // Log registration
        logMessage("New user registered: {$user['email']} (ID: {$user['id']}) from IP: {$clientIP}", 'info');
        
        return $user;
    }
    
    /**
     * Create user session
     */
    private function createUserSession($user) {
        // Regenerate session ID for security
        session_regenerate_id(true);
        
        // Store user data in session
        $_SESSION[$this->sessionKey] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'login_time' => time(),
            'last_activity' => time()
        ];
        
        // Set session timeout
        $_SESSION['expires_at'] = time() + SESSION_LIFETIME;
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if ($this->isLoggedIn()) {
            $userId = $this->getCurrentUser()['id'];
            logMessage("User logout: ID {$userId} from IP: " . getClientIP(), 'info');
        }
        
        // Clear user session data
        unset($_SESSION[$this->sessionKey]);
        unset($_SESSION['expires_at']);
        
        // Destroy session if no other data
        if (empty($_SESSION)) {
            session_destroy();
        }
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION[$this->sessionKey])) {
            return false;
        }
        
        // Check session expiration
        if (isset($_SESSION['expires_at']) && $_SESSION['expires_at'] < time()) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION[$this->sessionKey]['last_activity'] = time();
        $_SESSION['expires_at'] = time() + SESSION_LIFETIME;
        
        return true;
    }
    
    /**
     * Get current logged-in user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $_SESSION[$this->sessionKey];
    }
    
    /**
     * Get current user ID
     */
    public function getCurrentUserId() {
        $user = $this->getCurrentUser();
        return $user ? $user['id'] : null;
    }
    
    /**
     * Check if current user has specific role
     */
    public function hasRole($role) {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === $role;
    }
    
    /**
     * Check if current user is admin
     */
    public function isAdmin() {
        return $this->hasRole('admin');
    }
    
    /**
     * Require user to be logged in
     */
    public function requireLogin($redirectUrl = '/login.php') {
        if (!$this->isLoggedIn()) {
            // Store intended URL for redirect after login
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
            redirect(url($redirectUrl));
        }
    }
    
    /**
     * Require user to be admin
     */
    public function requireAdmin($redirectUrl = '/login.php') {
        $this->requireLogin($redirectUrl);
        
        if (!$this->isAdmin()) {
            setFlashMessage('error', 'Access denied. Admin privileges required.');
            redirect(url('/'));
        }
    }
    
    /**
     * Require user to be guest (not logged in)
     */
    public function requireGuest($redirectUrl = '/') {
        if ($this->isLoggedIn()) {
            redirect(url($redirectUrl));
        }
    }
    
    /**
     * Get redirect URL after login
     */
    public function getIntendedUrl($default = '/') {
        $url = $_SESSION['intended_url'] ?? $default;
        unset($_SESSION['intended_url']);
        return $url;
    }
    
    /**
     * Update current user's profile
     */
    public function updateProfile($data) {
        if (!$this->isLoggedIn()) {
            throw new Exception('User not logged in.');
        }
        
        $userId = $this->getCurrentUserId();
        $updatedUser = $this->userModel->updateProfile($userId, $data);
        
        // Update session data
        if ($updatedUser) {
            $_SESSION[$this->sessionKey]['name'] = $updatedUser['name'];
            $_SESSION[$this->sessionKey]['email'] = $updatedUser['email'];
        }
        
        return $updatedUser;
    }
    
    /**
     * Change current user's password
     */
    public function changePassword($currentPassword, $newPassword) {
        if (!$this->isLoggedIn()) {
            throw new Exception('User not logged in.');
        }
        
        $user = $this->getCurrentUser();
        
        // Verify current password
        if (!$this->userModel->authenticate($user['email'], $currentPassword)) {
            throw new Exception('Current password is incorrect.');
        }
        
        // Update password
        $this->userModel->updatePassword($user['id'], $newPassword);
        
        logMessage("Password changed for user ID: {$user['id']} ({$user['email']})", 'info');
        
        return true;
    }
    
    /**
     * Request password reset
     */
    public function requestPasswordReset($email) {
        // Rate limiting check
        $clientIP = getClientIP();
        $rateLimitKey = 'password_reset_' . $clientIP;
        
        if (!rateLimitCheck($rateLimitKey, 3, 300)) {
            throw new Exception('Too many password reset attempts. Please try again in 5 minutes.');
        }
        
        $resetData = $this->userModel->createPasswordResetToken($email);
        
        // In a real application, send email here
        // For now, we'll log the token (remove in production)
        if (APP_ENV !== 'production') {
            logMessage("Password reset token for {$email}: {$resetData['token']}", 'info');
        }
        
        // Send email (stub implementation)
        $this->sendPasswordResetEmail($resetData);
        
        logMessage("Password reset requested for email: {$email} from IP: {$clientIP}", 'info');
        
        return true;
    }
    
    /**
     * Reset password using token
     */
    public function resetPassword($token, $newPassword) {
        $result = $this->userModel->resetPassword($token, $newPassword);
        
        logMessage("Password reset completed using token: {$token}", 'info');
        
        return $result;
    }
    
    /**
     * Validate password reset token
     */
    public function validateResetToken($token) {
        return $this->userModel->validatePasswordResetToken($token);
    }
    
    /**
     * Send password reset email (stub implementation)
     */
    private function sendPasswordResetEmail($resetData) {
        $resetUrl = url("reset-password.php?token={$resetData['token']}");
        
        $subject = "Password Reset Request - " . APP_NAME;
        $message = "Hello {$resetData['user']['name']},\n\n";
        $message .= "You have requested a password reset for your account.\n\n";
        $message .= "Click the following link to reset your password:\n";
        $message .= $resetUrl . "\n\n";
        $message .= "This link will expire in 1 hour.\n\n";
        $message .= "If you did not request this reset, please ignore this email.\n\n";
        $message .= "Best regards,\n" . APP_NAME . " Team";
        
        // Log email content (in production, send actual email)
        logMessage("Password reset email for {$resetData['user']['email']}: {$resetUrl}", 'info');
        
        // TODO: Implement actual email sending
        // mail($resetData['user']['email'], $subject, $message);
        
        return true;
    }
    
    /**
     * Get user session information
     */
    public function getSessionInfo() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $user = $this->getCurrentUser();
        
        return [
            'user' => $user,
            'login_time' => $user['login_time'],
            'last_activity' => $user['last_activity'],
            'expires_at' => $_SESSION['expires_at'],
            'time_remaining' => $_SESSION['expires_at'] - time(),
            'client_ip' => getClientIP()
        ];
    }
}
?>