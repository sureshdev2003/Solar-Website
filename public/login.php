<?php
/**
 * User Login Page
 * 
 * This page handles user authentication with email and password.
 * Includes CSRF protection, rate limiting, and secure session management.
 * Redirects to intended URL after successful login or shows error messages.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

// Redirect if already logged in
requireGuest();

$error = '';
$email = '';

if (isPost()) {
    try {
        // Validate CSRF token
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']);
        
        // Validate input
        if (empty($email) || empty($password)) {
            throw new Exception('Email and password are required.');
        }
        
        // Attempt login
        $user = auth()->login($email, $password, $rememberMe);
        
        // Set success message
        setFlashMessage('success', 'Welcome back, ' . $user['name'] . '!');
        
        // Redirect to intended URL or dashboard
        $redirectUrl = $_POST['redirect'] ?? auth()->getIntendedUrl('/');
        redirect(url($redirectUrl));
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        logSecurityEvent('login_failed', ['email' => $email, 'error' => $error]);
    }
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeOutput($pageTitle . ' - ' . APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/base.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/auth.css'); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Login to <?php echo escapeOutput(APP_NAME); ?></h1>
                <p>Welcome back! Please sign in to your account.</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escapeOutput($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (hasFlashMessage('success')): ?>
                <div class="alert alert-success">
                    <?php echo escapeOutput(getFlashMessage('success')); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form" id="loginForm">
                <?php echo csrfField(); ?>
                
                <?php if (isset($_GET['redirect'])): ?>
                    <input type="hidden" name="redirect" value="<?php echo escapeOutput($_GET['redirect']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo escapeOutput($email); ?>"
                        required 
                        class="form-control"
                        autocomplete="email"
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        class="form-control"
                        autocomplete="current-password"
                    >
                </div>
                
                <div class="form-group form-checkbox">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me" value="1">
                        <span class="checkmark"></span>
                        Remember me for 30 days
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">
                    Sign In
                </button>
            </form>
            
            <div class="auth-links">
                <p>
                    <a href="<?php echo url('forgot-password.php'); ?>" class="link">
                        Forgot your password?
                    </a>
                </p>
                <p>
                    Don't have an account? 
                    <a href="<?php echo url('register.php'); ?>" class="link">
                        Sign up here
                    </a>
                </p>
            </div>
            
            <div class="auth-footer">
                <p>
                    <a href="<?php echo url('/'); ?>" class="link">
                        ← Back to Store
                    </a>
                </p>
            </div>
        </div>
    </div>
    
    <script src="<?php echo url('assets/js/auth.js'); ?>"></script>
</body>
</html>