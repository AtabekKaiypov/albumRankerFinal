<?php
/**
 * AlbumRanker - Config file
 * 
 * Basic settings here
 */

/**
 * Error settings
 * 
 * - E_ALL: Report all error types
 * - display_errors: Show errors on screen (for security)
 * - log_errors: Log errors to file
 * - error_log: Error log file location
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

/**
 * Time zone
 */
date_default_timezone_set('Europe/Istanbul');

/**
 * Session security
 * 
 * - secure: HTTPS connection check
 * - httponly: Block JavaScript access to cookie values
 * - samesite: Protect against CSRF attacks
 */
$secure = isset($_SERVER['HTTPS']);
$httponly = true;
$samesite = 'Lax';

/**
 * Session settings
 * Set security settings before session starts
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,        // Session ends when browser closes
        'path' => '/',          // Valid for all directories
        'domain' => '',         // Current domain
        'secure' => $secure,    // HTTPS check
        'httponly' => $httponly,// JavaScript access block
        'samesite' => $samesite // CSRF
         protection
    ]);
    session_start();
}

/**
 * Request limit check
 * 
 * Limits the number of requests that can be made in a certain period
 * Protects against brute force attacks
 * 
 * @param string $action Action name
 * @param int $maxAttempts Maximum allowed attempts
 * @param int $timeWindow Time window (seconds)
 * @return bool Request limit exceeded?
 */
function checkRateLimit($action, $maxAttempts, $timeWindow) {
    if (!isset($_SESSION['rate_limits'])) {
        $_SESSION['rate_limits'] = [];
    }
    
    $now = time();
    $key = $action . '_' . $_SESSION['user_id'];
    
    if (!isset($_SESSION['rate_limits'][$key])) {
        $_SESSION['rate_limits'][$key] = [
            'attempts' => 0,
            'first_attempt' => $now
        ];
    }
    
    $limit = &$_SESSION['rate_limits'][$key];
    
    // If time window has passed, reset the counter
    if ($now - $limit['first_attempt'] > $timeWindow) {
        $limit['attempts'] = 0;
        $limit['first_attempt'] = $now;
    }
    
    // Limit check
    if ($limit['attempts'] >= $maxAttempts) {
        return false;
    }
    
    // Increment attempt count
    $limit['attempts']++;
    return true;
}

/**
 * Database info
 */
$dbConfig = [
    'host' => 'localhost',      // Database server
    'name' => 'album_ranker',   // Database name
    'user' => 'root',          // Database user
    'pass' => '',              // Database password
    'charset' => 'utf8mb4'     // Character set
];

/**
 * Database connection
 * 
 * Create a secure database connection using PDO
 * Log errors and inform user if error occurs
 */
try {
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['name']};charset={$dbConfig['charset']}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,           // Error mode
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Default fetch mode
        PDO::ATTR_EMULATE_PREPARES => false                    // Use real prepared statements
    ];
    $conn = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $options);
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Could not connect to database. Please try again later.");
}

/**
 * File upload settings
 * 
 * - UPLOAD_DIR: Upload directory
 * - MAX_FILE_SIZE: Maximum file size (5MB)
 * - ALLOWED_IMAGE_TYPES: Allowed image formats
 * - ALLOWED_AUDIO_TYPES: Allowed audio formats
 */
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/x-png', 'image/gif']);
define('ALLOWED_AUDIO_TYPES', ['audio/mpeg', 'audio/wav', 'audio/ogg']);

/**
 * Create upload folders
 * 
 * Create necessary folders if they don't exist
 * Folders: covers (cover images), tracks (music files), profiles (profile images)
 */
array_map(function($dir) {
    $path = UPLOAD_DIR . $dir;
    !file_exists($path) && mkdir($path, 0777, true);
}, ['covers', 'tracks', 'profiles']);

/**
 * Load required files
 * 
 * - functions.php: General helper functions
 * - validation.php: Data validation functions
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/validation.php';

/**
 * Create CSRF token
 * 
 * Create a unique CSRF token for each session
 * This token is checked in form submissions
 */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Database relationship settings
 * 
 * When user is deleted, related albums are also deleted
 * 
 * Note: Run these SQL commands if needed:
 * ALTER TABLE albums DROP FOREIGN KEY albums_ibfk_1;
 * ALTER TABLE albums ADD CONSTRAINT albums_ibfk_1 
 * FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
 */
?> 