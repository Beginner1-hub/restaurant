<?php
// ============================================================
// config/app.php — Central configuration
// ============================================================

// Database
define('DB_HOST',    'localhost');
define('DB_NAME',    'restaurantos_v2');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// Application
define('APP_NAME',    'RestaurantOS');
define('APP_VERSION', '2.0');
define('APP_ENV',     'development'); // change to 'production' on live server

// Business rules
define('VAT_RATE',     0.20);   // 20%
define('SERVICE_RATE', 0.125);  // 12.5%
define('CURRENCY',     '£');

// Security
define('SESSION_LIFETIME',   3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION',   900);  // 15 minutes
define('BCRYPT_COST',        12);

// Paths
define('BASE_PATH', dirname(__DIR__));

// Session hardening — call before session_start()
function configure_session(): void {
    ini_set('session.use_strict_mode',    '1');
    ini_set('session.cookie_httponly',    '1');
    ini_set('session.cookie_samesite',    'Lax');
    ini_set('session.use_only_cookies',   '1');
    ini_set('session.gc_maxlifetime',     (string)SESSION_LIFETIME);
    if (APP_ENV === 'production') {
        ini_set('session.cookie_secure',  '1');
    }
}
