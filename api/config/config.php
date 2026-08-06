<?php
/**
 * GetThis.World Configuration File
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 */

// Environment detection
$environment = $_ENV['APP_ENV'] ?? 'development';

// Error reporting based on environment
if ($environment === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', '/var/log/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'getthis_world');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', 'utf8mb4');

// GetThis.Money API configuration
define('GETTHIS_MONEY_API_URL', $_ENV['GETTHIS_MONEY_API_URL'] ?? 'https://api.getthis.money');
define('GETTHIS_MONEY_API_KEY', $_ENV['GETTHIS_MONEY_API_KEY'] ?? '');

// Application settings
define('APP_NAME', 'GetThis.World');
define('APP_URL', $_ENV['APP_URL'] ?? 'https://getthis.world');
define('APP_VERSION', '1.0.0');

// Security settings
define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'your-jwt-secret-key');
define('SESSION_LIFETIME', 24 * 60 * 60); // 24 hours

// OAuth2 configuration
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GITHUB_CLIENT_ID', $_ENV['GITHUB_CLIENT_ID'] ?? '');
define('GITHUB_CLIENT_SECRET', $_ENV['GITHUB_CLIENT_SECRET'] ?? '');
define('FACEBOOK_CLIENT_ID', $_ENV['FACEBOOK_CLIENT_ID'] ?? '');
define('FACEBOOK_CLIENT_SECRET', $_ENV['FACEBOOK_CLIENT_SECRET'] ?? '');

// Stripe configuration for payments
define('STRIPE_PUBLISHABLE_KEY', $_ENV['STRIPE_PUBLISHABLE_KEY'] ?? '');
define('STRIPE_SECRET_KEY', $_ENV['STRIPE_SECRET_KEY'] ?? '');
define('STRIPE_WEBHOOK_SECRET', $_ENV['STRIPE_WEBHOOK_SECRET'] ?? '');

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// API rate limiting
define('API_RATE_LIMIT', $_ENV['API_RATE_LIMIT'] ?? 100); // requests per hour
define('API_RATE_WINDOW', 3600); // 1 hour in seconds

// Email configuration (for notifications)
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? '');
define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? 587);
define('SMTP_USER', $_ENV['SMTP_USER'] ?? '');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
define('FROM_EMAIL', $_ENV['FROM_EMAIL'] ?? 'hello@getthis.world');
define('FROM_NAME', $_ENV['FROM_NAME'] ?? 'GetThis.World');

// Social media integration
define('TWITTER_CONSUMER_KEY', $_ENV['TWITTER_CONSUMER_KEY'] ?? '');
define('TWITTER_CONSUMER_SECRET', $_ENV['TWITTER_CONSUMER_SECRET'] ?? '');

// Analytics
define('GOOGLE_ANALYTICS_ID', $_ENV['GOOGLE_ANALYTICS_ID'] ?? '');

// Cache settings
define('CACHE_ENABLED', $_ENV['CACHE_ENABLED'] ?? true);
define('CACHE_DURATION', $_ENV['CACHE_DURATION'] ?? 3600); // 1 hour

// Timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// CORS settings for API
$allowedOrigins = [
    'https://getthis.world',
    'https://www.getthis.world',
    'https://getthis.money',
    'https://www.getthis.money'
];

if ($environment === 'development') {
    $allowedOrigins[] = 'http://localhost:3000';
    $allowedOrigins[] = 'http://localhost:8000';
    $allowedOrigins[] = 'http://127.0.0.1:3000';
    $allowedOrigins[] = 'http://127.0.0.1:8000';
}

define('ALLOWED_ORIGINS', $allowedOrigins);

// Helper function to check if request is from allowed origin
function isAllowedOrigin($origin) {
    return in_array($origin, ALLOWED_ORIGINS);
}

// Helper function to get environment variable with default
function env($key, $default = null) {
    return $_ENV[$key] ?? $default;
}

// Helper function for secure random string generation
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}
?>
