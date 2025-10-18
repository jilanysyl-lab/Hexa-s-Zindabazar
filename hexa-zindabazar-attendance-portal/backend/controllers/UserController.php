<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';

final class UserController {
    private static function assertAdmin(): array {
        $token = require_auth_header();
        try { $payload = Jwt::verify($token); } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401); exit; }
        if (($payload['role'] ?? '') !== 'Admin') { json_response(['error' => 'Forbidden'], 403); exit; }
        return $payload;
    }

    public static function index(): void {
        self::assertAdmin();
        $pdo = Database::connection();
        $rows = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
        json_response(['users' => $rows]);
    }

    public static function create(): void {
        self::assertAdmin();
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $role = (string)($input['role'] ?? 'Teacher');
        $password = (string)($input['password'] ?? '');
        if ($name === '' || $email === '' || $password === '') { json_response(['error' => 'Missing fields'], 422); return; }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO users (name, email, role, password_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $role, $hash]);
        json_response(['id' => (int)$pdo->lastInsertId()]);
    }

    public static function update(int $id): void {
        self::assertAdmin();
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $role = $input['role'] ?? null;
        $password = $input['password'] ?? null;
        $hash = $password ? password_hash((string)$password, PASSWORD_BCRYPT) : null;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE users SET name = COALESCE(?, name), email = COALESCE(?, email), role = COALESCE(?, role), password_hash = COALESCE(?, password_hash) WHERE id = ?');
        $stmt->execute([$name !== '' ? $name : null, $email !== '' ? $email : null, $role, $hash, $id]);
        json_response(['updated' => true]);
    }

    public static function delete(int $id): void {
        self::assertAdmin();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['deleted' => true]);
    }
}
