<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';

final class AttendanceController {
    private static function assertAuth(): array {
        $token = require_auth_header();
        try { return Jwt::verify($token); } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401); exit; }
    }

    public static function mark(): void {
        $payload = self::assertAuth();
        if (!in_array($payload['role'] ?? '', ['Admin', 'Teacher', 'Data Entry'], true)) {
            json_response(['error' => 'Forbidden'], 403); return; }
        $input = require_json();
        $studentId = (int)($input['student_id'] ?? 0);
        $status = strtoupper(trim((string)($input['status'] ?? '')));
        $date = (string)($input['date'] ?? date('Y-m-d'));
        if ($studentId <= 0 || !in_array($status, ['PRESENT','ABSENT','LATE'], true)) {
            json_response(['error' => 'Invalid data'], 422); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO attendance (student_id, date, status, marked_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)');
        $stmt->execute([$studentId, $date, $status, (int)$payload['uid']]);
        json_response(['marked' => true]);
    }

    public static function batchDaily(): void {
        self::assertAuth();
        $batchId = (int)($_GET['batch_id'] ?? 0);
        $date = (string)($_GET['date'] ?? date('Y-m-d'));
        if ($batchId <= 0) { json_response(['error' => 'batch_id required'], 422); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT s.id as student_id, s.name, s.student_code, COALESCE(a.status, "") as status FROM students s LEFT JOIN attendance a ON a.student_id = s.id AND a.date = ? WHERE s.batch_id = ? ORDER BY s.name');
        $stmt->execute([$date, $batchId]);
        json_response(['records' => $stmt->fetchAll()]);
    }
}
