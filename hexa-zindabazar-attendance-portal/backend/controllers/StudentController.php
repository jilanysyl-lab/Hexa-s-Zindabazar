<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';

final class StudentController {
    private static function assertAuth(): array {
        $token = require_auth_header();
        try { return Jwt::verify($token); } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401); exit; }
    }

    public static function index(): void {
        self::assertAuth();
        $batchId = isset($_GET['batch_id']) ? (int)$_GET['batch_id'] : null;
        $search = isset($_GET['q']) ? '%' . $_GET['q'] . '%' : null;
        $pdo = Database::connection();
        if ($batchId && $search) {
            $stmt = $pdo->prepare('SELECT * FROM students WHERE batch_id = ? AND (name LIKE ? OR student_code LIKE ?) ORDER BY name');
            $stmt->execute([$batchId, $search, $search]);
            json_response(['students' => $stmt->fetchAll()]);
        } elseif ($batchId) {
            $stmt = $pdo->prepare('SELECT * FROM students WHERE batch_id = ? ORDER BY name');
            $stmt->execute([$batchId]);
            json_response(['students' => $stmt->fetchAll()]);
        } elseif ($search) {
            $stmt = $pdo->prepare('SELECT * FROM students WHERE name LIKE ? OR student_code LIKE ? ORDER BY name');
            $stmt->execute([$search, $search]);
            json_response(['students' => $stmt->fetchAll()]);
        } else {
            $rows = $pdo->query('SELECT * FROM students ORDER BY name')->fetchAll();
            json_response(['students' => $rows]);
        }
    }

    public static function create(): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin', 'Data Entry', 'Teacher'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $studentCode = trim((string)($input['student_code'] ?? ''));
        $batchId = (int)($input['batch_id'] ?? 0);
        if ($name === '' || $studentCode === '' || $batchId <= 0) {
            json_response(['error' => 'Missing fields'], 422); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO students (name, student_code, batch_id) VALUES (?, ?, ?)');
        $stmt->execute([$name, $studentCode, $batchId]);
        json_response(['id' => (int)$pdo->lastInsertId()]);
    }

    public static function update(int $id): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin', 'Data Entry', 'Teacher'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $input = require_json();
        $name = trim((string)($input['name'] ?? ''));
        $studentCode = trim((string)($input['student_code'] ?? ''));
        $batchId = $input['batch_id'] ?? null;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE students SET name = COALESCE(?, name), student_code = COALESCE(?, student_code), batch_id = COALESCE(?, batch_id) WHERE id = ?');
        $stmt->execute([$name !== '' ? $name : null, $studentCode !== '' ? $studentCode : null, is_null($batchId) ? null : (int)$batchId, $id]);
        json_response(['updated' => true]);
    }

    public static function delete(int $id): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['deleted' => true]);
    }
}
