<?php
/**
 * User Registration Page
 * 
 * This page handles new user registration with validation and security measures.
 * Includes password strength checking, email validation, and CSRF protection.
 * Automatically logs in user after successful registration.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

// Redirect if already logged in
requireGuest();

$error = '';
$formData = [
    'name' => '',
    'email' => ''
];

if (isPost()) {
    try {
        // Validate CSRF token
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        // Get and sanitize form data
        $formData['name'] = sanitizeInput($_POST['name'] ?? '');
        $formData['email'] = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        
        // Validate required fields
        if (empty($formData['name'])) {
            throw new Exception('Full name is required.');
        }
        
        if (empty($formData['email'])) {
            throw new Exception('Email address is required.');
        }
        
        if (empty($password)) {
            throw new Exception('Password is required.');
        }
        
        // Validate email format
        if (!validateEmail($formData['email'])) {
            throw new Exception('Please enter a valid email address.');
        }
        
        // Validate password strength
        if (!validatePassword($password)) {
            throw new Exception('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.');
        }
        
        // Validate password confirmation
        if ($password !== $passwordConfirmation) {
            throw new Exception('Password confirmation does not match.');
        }
        
        // Prepare registration data
        $registrationData = [
            'name' => $formData['name'],
            'email' => $formData['email'],
            'password' => $password
        ];
        
        // Register user
        $user = auth()->register($registrationData);
        
        // Set success message
        setFlashMessage('success', 'Welcome to ' . APP_NAME . ', ' . $user['name'] . '! Your account has been created successfully.');
        
        // Redirect to dashboard or intended URL
        $redirectUrl = $_POST['redirect'] ?? '/';
        redirect(url($redirectUrl));
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        logSecurityEvent('registration_failed', [
            'email' => $formData['email'], 
            'name' => $formData['name'],
            'error' => $error
        ]);
    }
}

$pageTitle = 'Create Account';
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
                <h1>Create Your Account</h1>
                <p>Join <?php echo escapeOutput(APP_NAME); ?> and start shopping for solar products.</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escapeOutput($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form" id="registerForm">
                <?php echo csrfField(); ?>
                
                <?php if (isset($_GET['redirect'])): ?>
                    <input type="hidden" name="redirect" value="<?php echo escapeOutput($_GET['redirect']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        value="<?php echo escapeOutput($formData['name']); ?>"
                        required 
                        class="form-control"
                        autocomplete="name"
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo escapeOutput($formData['email']); ?>"
                        required 
                        class="form-control"
                        autocomplete="email"
                    >
                    <small class="form-text">We'll never share your email with anyone else.</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        class="form-control"
                        autocomplete="new-password"
                        minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                    >
                    <div class="password-strength" id="passwordStrength" style="display: none;">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <div class="strength-text" id="strengthText"></div>
                        <ul class="strength-requirements" id="strengthRequirements"></ul>
                    </div>
                    <small class="form-text">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters required.</small>
                </div>
                
                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        required 
                        class="form-control"
                        autocomplete="new-password"
                    >
                    <div class="password-match" id="passwordMatch" style="display: none;"></div>
                </div>
                
                <div class="form-group form-checkbox">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms" value="1" required>
                        <span class="checkmark"></span>
                        I agree to the <a href="<?php echo url('terms.php'); ?>" target="_blank" class="link">Terms of Service</a> 
                        and <a href="<?php echo url('privacy.php'); ?>" target="_blank" class="link">Privacy Policy</a>
                    </label>
                </div>
                
                <div class="form-group form-checkbox">
                    <label class="checkbox-label">
                        <input type="checkbox" name="newsletter" value="1">
                        <span class="checkmark"></span>
                        Subscribe to our newsletter for solar product updates and special offers
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                    Create Account
                </button>
            </form>
            
            <div class="auth-links">
                <p>
                    Already have an account? 
                    <a href="<?php echo url('login.php'); ?>" class="link">
                        Sign in here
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
    <script>
        // Password strength checker
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const strengthDiv = document.getElementById('passwordStrength');
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            const strengthReqs = document.getElementById('strengthRequirements');
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                
                if (password.length > 0) {
                    strengthDiv.style.display = 'block';
                    checkPasswordStrength(password);
                } else {
                    strengthDiv.style.display = 'none';
                }
                
                checkPasswordMatch();
            });
            
            confirmInput.addEventListener('input', checkPasswordMatch);
            
            function checkPasswordStrength(password) {
                const requirements = [
                    { regex: /.{8,}/, text: 'At least 8 characters' },
                    { regex: /[a-z]/, text: 'Lowercase letter' },
                    { regex: /[A-Z]/, text: 'Uppercase letter' },
                    { regex: /[0-9]/, text: 'Number' },
                    { regex: /[^a-zA-Z0-9]/, text: 'Special character' }
                ];
                
                let score = 0;
                let reqsHtml = '';
                
                requirements.forEach(req => {
                    const met = req.regex.test(password);
                    if (met) score++;
                    reqsHtml += `<li class="${met ? 'met' : 'unmet'}">${req.text}</li>`;
                });
                
                strengthReqs.innerHTML = reqsHtml;
                
                const levels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
                const colors = ['#ff4444', '#ff8800', '#ffbb00', '#88cc00', '#00cc44'];
                
                const level = Math.min(score, 4);
                strengthFill.style.width = ((score / 5) * 100) + '%';
                strengthFill.style.backgroundColor = colors[level];
                strengthText.textContent = levels[level];
                strengthText.className = 'strength-text level-' + level;
            }
            
            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (confirm.length > 0) {
                    matchDiv.style.display = 'block';
                    if (password === confirm) {
                        matchDiv.innerHTML = '<span class="match-success">✓ Passwords match</span>';
                        matchDiv.className = 'password-match success';
                    } else {
                        matchDiv.innerHTML = '<span class="match-error">✗ Passwords do not match</span>';
                        matchDiv.className = 'password-match error';
                    }
                } else {
                    matchDiv.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>