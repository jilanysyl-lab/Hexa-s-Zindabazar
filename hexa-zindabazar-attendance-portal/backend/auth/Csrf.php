<?php
// Double-submit cookie CSRF implementation

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

final class Csrf {
    public static function ensureToken(): string {
        global $CSRF_COOKIE, $SESSION_SECURE;
        if (!isset($_COOKIE[$CSRF_COOKIE])) {
            $token = bin2hex(random_bytes(32));
            setcookie($CSRF_COOKIE, $token, [
                'expires' => time() + 86400 * 14,
                'path' => '/',
                'secure' => $SESSION_SECURE,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            return $token;
        }
        return (string) $_COOKIE[$CSRF_COOKIE];
    }

    public static function validateOnUnsafe(): void {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            global $CSRF_COOKIE;
            $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            $cookie = $_COOKIE[$CSRF_COOKIE] ?? '';
            if (!$header || !$cookie || !hash_equals($cookie, $header)) {
                json_response(['error' => 'CSRF validation failed'], 419);
                exit;
            }
        }
    }
}
