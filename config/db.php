<?php
/**
 * Database Configuration & Connection
 * Department of Provincial Treasury - North Western Province
 * Cloud-Native & DevOps Ready (12-Factor App Environment Configuration)
 */

// Harden PHP Session Cookie & Mode Defaults (before any session_start)
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.cookie_samesite', 'Lax');
}

// Load .env file if it exists in the root directory
(function() {
    $env_file = dirname(__DIR__) . '/.env';
    if (is_file($env_file)) {
        $lines = @file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) continue;
                if (str_contains($line, '=')) {
                    list($key, $val) = explode('=', $line, 2);
                    $key = trim($key);
                    $val = trim($val);
                    if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                        (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                        $val = substr($val, 1, -1);
                    }
                    if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                        putenv("$key=$val");
                        $_ENV[$key] = $val;
                        $_SERVER[$key] = $val;
                    }
                }
            }
        }
    }
})();

// Helper function to safely read environment variables with fallback
if (!function_exists('env_val')) {
    function env_val($key, $default = null) {
        $val = getenv($key);
        if ($val === false) {
            $val = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
        }
        return $val;
    }
}

// Database Connection Parameters (Env Variable first, local XAMPP default fallback)
if (!defined('DB_HOST'))    define('DB_HOST', env_val('DB_HOST', 'localhost'));
if (!defined('DB_PORT'))    define('DB_PORT', env_val('DB_PORT', '3306'));
if (!defined('DB_NAME'))    define('DB_NAME', env_val('DB_NAME', 'treasury-new'));
if (!defined('DB_USER'))    define('DB_USER', env_val('DB_USER', 'root'));
if (!defined('DB_PASS'))    define('DB_PASS', env_val('DB_PASS', ''));
if (!defined('DB_CHARSET')) define('DB_CHARSET', env_val('DB_CHARSET', 'utf8mb4'));

function get_db_connection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $debug = env_val('APP_DEBUG', 'true');
            if (filter_var($debug, FILTER_VALIDATE_BOOLEAN)) {
                die("Database Connection Error: " . $e->getMessage());
            } else {
                error_log("Database Connection Error: " . $e->getMessage());
                http_response_code(500);
                die("Service Temporarily Unavailable. Please try again later.");
            }
        }
    }
    return $pdo;
}
