<?php
// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Session configuration
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

// Define directories
define('DATA_DIR', __DIR__ . '/data/');
define('UPLOADS_DIR', __DIR__ . '/../assets/uploads/gallery/');

// Ensure directories exist
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}
if (!is_dir(UPLOADS_DIR)) {
    mkdir(UPLOADS_DIR, 0755, true);
}

// Default admin credentials (bcrypt hashed)
// Username: admin
// Password: mitterlehner2026
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', '$2y$10$8Yf8zK3n2mL9pQwXvRtU4.9X3K5m8N1qL7oP2sT5vW9yZ2aB6cD5K');

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require login, redirect if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Load JSON file and return as array
 */
function loadJSON($file) {
    if (!file_exists($file)) {
        return null;
    }
    $content = file_get_contents($file);
    return json_decode($content, true);
}

/**
 * Save data to JSON file
 */
function saveJSON($file, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $json) !== false;
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token for form
 */
function getCSRFTokenField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken()) . '">';
}

/**
 * Log login attempt for rate limiting
 */
function logLoginAttempt($ip) {
    $file = DATA_DIR . 'login_attempts.json';
    $attempts = loadJSON($file) ?? [];

    if (!isset($attempts[$ip])) {
        $attempts[$ip] = [];
    }

    // Remove attempts older than 15 minutes
    $cutoff = time() - (15 * 60);
    $attempts[$ip] = array_filter($attempts[$ip], function($timestamp) use ($cutoff) {
        return $timestamp > $cutoff;
    });

    // Add new attempt
    $attempts[$ip][] = time();
    saveJSON($file, $attempts);
}

/**
 * Check if IP is rate limited
 */
function isRateLimited($ip) {
    $file = DATA_DIR . 'login_attempts.json';
    $attempts = loadJSON($file) ?? [];

    if (!isset($attempts[$ip])) {
        return false;
    }

    // Remove attempts older than 15 minutes
    $cutoff = time() - (15 * 60);
    $valid_attempts = array_filter($attempts[$ip], function($timestamp) use ($cutoff) {
        return $timestamp > $cutoff;
    });

    return count($valid_attempts) >= 5;
}

/**
 * Get client IP address
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}
?>
