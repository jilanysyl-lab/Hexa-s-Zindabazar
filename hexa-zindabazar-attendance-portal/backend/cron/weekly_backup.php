<?php
// Simple weekly backup script: dumps database into backend/uploads/backups

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

$host = env('DB_HOST', '127.0.0.1');
$port = (int) env('DB_PORT', '3306');
$db   = env('DB_NAME', 'hexa_portal');
$user = env('DB_USER', 'root');
$pass = env('DB_PASS', '');
$backupDir = env('BACKUP_DIR', __DIR__ . '/../uploads/backups');
if (!is_dir($backupDir)) @mkdir($backupDir, 0775, true);
$filename = $backupDir . '/backup_' . date('Ymd_His') . '.sql';

// Requires mysqldump installed on server
$cmd = sprintf('mysqldump -h%s -P%d -u%s %s %s > %s',
    escapeshellarg($host), $port, escapeshellarg($user), $pass !== '' ? '-p'.escapeshellarg($pass) : '', escapeshellarg($db), escapeshellarg($filename)
);

// phpcs:ignore
system($cmd, $exitCode);
if ($exitCode !== 0) {
    file_put_contents($backupDir . '/backup_error.log', date('c') . " mysqldump failed with code $exitCode\n", FILE_APPEND);
}
