<?php

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/Jwt.php';

final class ReportController {
    private static function assertAuth(): array {
        $token = require_auth_header();
        try { return Jwt::verify($token); } catch (Throwable $e) {
            json_response(['error' => 'Unauthorized'], 401); exit; }
    }

    public static function summary(): void {
        self::assertAuth();
        $pdo = Database::connection();
        $totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
        $today = date('Y-m-d');
        $present = (int)$pdo->prepare('SELECT COUNT(*) FROM attendance WHERE date=? AND status="PRESENT"');
        $stmt = $pdo->prepare('SELECT status, COUNT(*) c FROM attendance WHERE date=? GROUP BY status');
        $stmt->execute([$today]);
        $byStatus = $stmt->fetchAll();
        $map = ['PRESENT'=>0,'ABSENT'=>0,'LATE'=>0];
        foreach($byStatus as $r){ $map[$r['status']] = (int)$r['c']; }
        json_response(['total_students'=>$totalStudents,'today'=>$map]);
    }

    public static function studentTrend(int $studentId): void {
        self::assertAuth();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT date, status FROM attendance WHERE student_id=? ORDER BY date DESC LIMIT 30');
        $stmt->execute([$studentId]);
        json_response(['trend' => $stmt->fetchAll()]);
    }
}
