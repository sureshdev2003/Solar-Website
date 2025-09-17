<?php
/**
 * Solar E-Commerce Configuration File
 * 
 * This file loads environment variables from .env file and sets up application constants.
 * It provides centralized configuration management for database, security, and application settings.
 * Required environment variables: DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load environment variables from .env file
function loadEnv($path) {
    if (!file_exists($path)) {
        throw new Exception('.env file not found. Please copy .env.example to .env and configure.');
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Load environment configuration
$envPath = dirname(__DIR__) . '/.env';
loadEnv($envPath);

// Helper function to get environment variables with defaults
function env($key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    
    // Convert string booleans to actual booleans
    if (strtolower($value) === 'true') return true;
    if (strtolower($value) === 'false') return false;
    
    return $value;
}

// Database Configuration
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'solar_ecommerce'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// Application Configuration
define('APP_NAME', env('APP_NAME', 'Solar E-Commerce'));
define('APP_URL', env('APP_URL', 'http://localhost'));
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', env('APP_DEBUG', true));

// Security Configuration
define('SESSION_LIFETIME', (int)env('SESSION_LIFETIME', 7200));
define('CSRF_TOKEN_NAME', env('CSRF_TOKEN_NAME', 'csrf_token'));
define('PASSWORD_MIN_LENGTH', (int)env('PASSWORD_MIN_LENGTH', 8));

// File Upload Configuration
define('UPLOAD_MAX_SIZE', (int)env('UPLOAD_MAX_SIZE', 5242880)); // 5MB
define('UPLOAD_ALLOWED_TYPES', env('UPLOAD_ALLOWED_TYPES', 'jpg,jpeg,png,gif,webp'));
define('UPLOAD_PATH', env('UPLOAD_PATH', 'uploads/'));

// Email Configuration
define('MAIL_HOST', env('MAIL_HOST', 'smtp.example.com'));
define('MAIL_PORT', (int)env('MAIL_PORT', 587));
define('MAIL_USERNAME', env('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', env('MAIL_PASSWORD', ''));
define('MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS', 'noreply@solarstore.com'));
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Solar Store'));

// Payment Configuration
define('PAYMENT_PROVIDER', env('PAYMENT_PROVIDER', 'stub'));
define('PAYMENT_API_KEY', env('PAYMENT_API_KEY', ''));
define('PAYMENT_WEBHOOK_SECRET', env('PAYMENT_WEBHOOK_SECRET', ''));

// Cache Configuration
define('CACHE_ENABLED', env('CACHE_ENABLED', true));
define('CACHE_LIFETIME', (int)env('CACHE_LIFETIME', 3600));

// Logging Configuration
define('LOG_LEVEL', env('LOG_LEVEL', 'info'));
define('LOG_FILE', env('LOG_FILE', 'logs/app.log'));

// Set error reporting based on environment
if (APP_ENV === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Set timezone
date_default_timezone_set('UTC');

// Security headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    
    if (APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
?>