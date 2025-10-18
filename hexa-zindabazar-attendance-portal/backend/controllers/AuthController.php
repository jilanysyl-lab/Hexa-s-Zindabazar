<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';
require_once __DIR__ . '/../auth/Csrf.php';

final class AuthController {
    public static function login(): void {
        Csrf::ensureToken();
        Csrf::validateOnUnsafe();
        $input = require_json();
        $email = trim((string)($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if ($email === '' || $password === '') {
            json_response(['error' => 'Email and password required'], 422);
            return;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_response(['error' => 'Invalid credentials'], 401);
            return;
        }
        $token = Jwt::sign(['uid' => (int)$user['id'], 'role' => $user['role']]);
        unset($user['password_hash']);
        json_response(['token' => $token, 'user' => $user]);
    }

    public static function me(): void {
        try {
            $token = require_auth_header();
            $payload = Jwt::verify($token);
            $pdo = Database::connection();
            $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
            $stmt->execute([(int)$payload['uid']]);
            $user = $stmt->fetch();
            if (!$user) {
                json_response(['error' => 'User not found'], 404);
                return;
            }
            json_response(['user' => $user]);
        } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401);
        }
    }
}
