<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';

final class BatchController {
    private static function assertAuth(): array {
        $token = require_auth_header();
        try { return Jwt::verify($token); } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401); exit; }
    }

    public static function index(): void {
        self::assertAuth();
        $pdo = Database::connection();
        $rows = $pdo->query('SELECT b.*, (SELECT COUNT(*) FROM students s WHERE s.batch_id = b.id) AS total_students FROM batches b ORDER BY b.created_at DESC')->fetchAll();
        json_response(['batches' => $rows]);
    }

    public static function create(): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin', 'Teacher'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $teacherId = (int)($input['teacher_id'] ?? 0);
        if ($name === '') { json_response(['error' => 'Name required'], 422); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO batches (name, teacher_id) VALUES (?, ?)');
        $stmt->execute([$name, $teacherId ?: null]);
        json_response(['id' => (int)$pdo->lastInsertId()]);
    }

    public static function update(int $id): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin', 'Teacher'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $teacherId = $input['teacher_id'] ?? null;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE batches SET name = COALESCE(?, name), teacher_id = COALESCE(?, teacher_id) WHERE id = ?');
        $stmt->execute([$name !== '' ? $name : null, is_null($teacherId) ? null : (int)$teacherId, $id]);
        json_response(['updated' => true]);
    }

    public static function delete(int $id): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM batches WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['deleted' => true]);
    }
}
