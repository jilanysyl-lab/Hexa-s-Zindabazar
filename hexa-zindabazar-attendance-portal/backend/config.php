<?php
// Global configuration and environment loader for Hexa’s Zindabazar Attendance Portal

declare(strict_types=1);

// Load .env (very small parser)
function env(string $key, ?string $default = null): ?string {
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $paths = [__DIR__ . '/../.env', __DIR__ . '/.env', dirname(__DIR__) . '/.env'];
        foreach ($paths as $path) {
            if (is_file($path)) {
                $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (str_starts_with(trim($line), '#')) continue;
                    $parts = explode('=', $line, 2);
                    if (count($parts) === 2) {
                        $vars[trim($parts[0])] = trim(trim($parts[1]), "\"' ");
                    }
                }
            }
        }
        // Overlay with actual environment variables
        foreach ($_ENV as $k => $v) { $vars[$k] = $v; }
        foreach ($_SERVER as $k => $v) { if (is_string($v)) $vars[$k] = $v; }
    }
    return $vars[$key] ?? $default;
}

// Basic settings
const APP_NAME = 'Hexa\'s Zindabazar Attendance Portal';
$APP_ENV = env('APP_ENV', 'development');
$IS_DEV = $APP_ENV !== 'production';

if ($IS_DEV) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

// CORS headers (simple, can be restricted via ALLOWED_ORIGINS)
$allowedOrigins = array_map('trim', explode(',', env('ALLOWED_ORIGINS', '*')));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && (in_array('*', $allowedOrigins, true) || in_array($origin, $allowedOrigins, true))) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Paths
$UPLOAD_DIR = env('UPLOAD_DIR', 'uploads');
$BACKUP_DIR = env('BACKUP_DIR', __DIR__ . '/uploads/backups');
$LOGO_DIR = env('LOGO_DIR', __DIR__ . '/uploads/logos');
if (!is_dir($BACKUP_DIR)) @mkdir($BACKUP_DIR, 0775, true);
if (!is_dir($LOGO_DIR)) @mkdir($LOGO_DIR, 0775, true);

// Security
$JWT_SECRET = env('JWT_SECRET', 'dev_secret_change_me');
$JWT_EXPIRES_IN = (int) env('JWT_EXPIRES_IN', '3600');
$REFRESH_EXPIRES_IN = (int) env('REFRESH_EXPIRES_IN', '1209600');
$CSRF_COOKIE = env('CSRF_COOKIE', 'hexa_csrf');
$SESSION_SECURE = filter_var(env('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOLEAN);

// Helpers
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
}

function require_json(): array {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '[]', true);
    return is_array($payload) ? $payload : [];
}

function require_auth_header(): string {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$auth || !str_starts_with($auth, 'Bearer ')) {
        json_response(['error' => 'Unauthorized'], 401);
        exit;
    }
    return substr($auth, 7);
}
