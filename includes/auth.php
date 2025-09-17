<?php
/**
 * Authentication Helper Functions
 * 
 * This file provides global authentication helper functions and middleware
 * for easy access to authentication functionality throughout the application.
 * Includes session management, role checking, and authentication guards.
 */

require_once __DIR__ . '/../src/services/AuthService.php';

// Global authentication service instance
$authService = new AuthService();

/**
 * Global Authentication Helper Functions
 */

function auth() {
    global $authService;
    return $authService;
}

function isLoggedIn() {
    return auth()->isLoggedIn();
}

function getCurrentUser() {
    return auth()->getCurrentUser();
}

function getCurrentUserId() {
    return auth()->getCurrentUserId();
}

function isAdmin() {
    return auth()->isAdmin();
}

function hasRole($role) {
    return auth()->hasRole($role);
}

function requireLogin($redirectUrl = '/login.php') {
    auth()->requireLogin($redirectUrl);
}

function requireAdmin($redirectUrl = '/login.php') {
    auth()->requireAdmin($redirectUrl);
}

function requireGuest($redirectUrl = '/') {
    auth()->requireGuest($redirectUrl);
}

/**
 * Authentication Middleware Functions
 */

function authMiddleware() {
    requireLogin();
}

function adminMiddleware() {
    requireAdmin();
}

function guestMiddleware() {
    requireGuest();
}

/**
 * Template Helper Functions
 */

function userDisplayName() {
    $user = getCurrentUser();
    return $user ? escapeOutput($user['name']) : 'Guest';
}

function userEmail() {
    $user = getCurrentUser();
    return $user ? escapeOutput($user['email']) : '';
}

function userRole() {
    $user = getCurrentUser();
    return $user ? $user['role'] : 'guest';
}

function isCurrentUser($userId) {
    return getCurrentUserId() == $userId;
}

/**
 * Navigation Helper Functions
 */

function showAdminNav() {
    return isAdmin();
}

function showUserNav() {
    return isLoggedIn();
}

function showGuestNav() {
    return !isLoggedIn();
}

/**
 * Form Helper Functions
 */

function loginForm($action = '/login.php', $redirectUrl = null) {
    $redirect = $redirectUrl ? '<input type="hidden" name="redirect" value="' . escapeOutput($redirectUrl) . '">' : '';
    
    return '
    <form method="POST" action="' . escapeOutput($action) . '" class="auth-form">
        ' . csrfField() . '
        ' . $redirect . '
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required class="form-control">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required class="form-control">
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="remember_me" value="1">
                Remember me
            </label>
        </div>
        <button type="submit" class="btn btn-primary">Login</button>
    </form>';
}

function registerForm($action = '/register.php') {
    return '
    <form method="POST" action="' . escapeOutput($action) . '" class="auth-form">
        ' . csrfField() . '
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required class="form-control">
        </div>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required class="form-control">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required class="form-control" minlength="' . PASSWORD_MIN_LENGTH . '">
            <small class="form-text">Minimum ' . PASSWORD_MIN_LENGTH . ' characters</small>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required class="form-control">
        </div>
        <button type="submit" class="btn btn-primary">Register</button>
    </form>';
}

/**
 * Session Management Functions
 */

function extendSession() {
    if (isLoggedIn()) {
        $_SESSION['expires_at'] = time() + SESSION_LIFETIME;
    }
}

function getSessionTimeRemaining() {
    if (!isLoggedIn()) {
        return 0;
    }
    
    return max(0, $_SESSION['expires_at'] - time());
}

function isSessionExpiringSoon($threshold = 300) {
    return getSessionTimeRemaining() <= $threshold && getSessionTimeRemaining() > 0;
}

/**
 * Security Helper Functions
 */

function logSecurityEvent($event, $details = []) {
    $user = getCurrentUser();
    $userId = $user ? $user['id'] : 'guest';
    $userEmail = $user ? $user['email'] : 'guest';
    $clientIP = getClientIP();
    
    $logData = [
        'event' => $event,
        'user_id' => $userId,
        'user_email' => $userEmail,
        'client_ip' => $clientIP,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'timestamp' => date('Y-m-d H:i:s'),
        'details' => $details
    ];
    
    logMessage("Security Event: {$event} - User: {$userEmail} - IP: {$clientIP} - Details: " . json_encode($details), 'security');
}

function checkSuspiciousActivity() {
    $clientIP = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Check for suspicious patterns
    $suspiciousPatterns = [
        'bot', 'crawler', 'spider', 'scraper', 'hack', 'exploit'
    ];
    
    foreach ($suspiciousPatterns as $pattern) {
        if (stripos($userAgent, $pattern) !== false) {
            logSecurityEvent('suspicious_user_agent', ['user_agent' => $userAgent]);
            return true;
        }
    }
    
    return false;
}

/**
 * Role-based Content Functions
 */

function ifLoggedIn($content) {
    return isLoggedIn() ? $content : '';
}

function ifGuest($content) {
    return !isLoggedIn() ? $content : '';
}

function ifAdmin($content) {
    return isAdmin() ? $content : '';
}

function ifRole($role, $content) {
    return hasRole($role) ? $content : '';
}

/**
 * Authentication Status Functions
 */

function getAuthStatus() {
    if (!isLoggedIn()) {
        return [
            'authenticated' => false,
            'user' => null,
            'role' => 'guest'
        ];
    }
    
    $user = getCurrentUser();
    
    return [
        'authenticated' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'role' => $user['role'],
        'session_expires' => $_SESSION['expires_at'],
        'time_remaining' => getSessionTimeRemaining()
    ];
}

function getAuthStatusJson() {
    return json_encode(getAuthStatus());
}

/**
 * Logout Helper
 */

function logoutUser($redirectUrl = '/') {
    auth()->logout();
    setFlashMessage('success', 'You have been logged out successfully.');
    redirect(url($redirectUrl));
}

/**
 * Password Strength Checker
 */

function checkPasswordStrength($password) {
    $strength = 0;
    $feedback = [];
    
    if (strlen($password) >= 8) {
        $strength += 1;
    } else {
        $feedback[] = 'Use at least 8 characters';
    }
    
    if (preg_match('/[a-z]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Include lowercase letters';
    }
    
    if (preg_match('/[A-Z]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Include uppercase letters';
    }
    
    if (preg_match('/[0-9]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Include numbers';
    }
    
    if (preg_match('/[^a-zA-Z0-9]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Include special characters';
    }
    
    $levels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    
    return [
        'score' => $strength,
        'level' => $levels[min($strength, 4)],
        'feedback' => $feedback
    ];
}
?>