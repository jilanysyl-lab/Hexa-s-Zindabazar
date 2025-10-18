<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/BatchController.php';
require_once __DIR__ . '/../controllers/StudentController.php';
require_once __DIR__ . '/../controllers/AttendanceController.php';
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../auth/Csrf.php';

Csrf::ensureToken();
Csrf::validateOnUnsafe();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

function route_matches(string $pattern, string $path, array &$params = []): bool {
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
    if (preg_match($regex, $path, $m)) {
        foreach ($m as $k => $v) if (!is_int($k)) $params[$k] = $v;
        return true;
    }
    return false;
}

if ($path === '/api/health') {
    json_response(['status' => 'ok', 'time' => time()]);
    exit;
}

if ($method === 'POST' && $path === '/api/auth/login') return AuthController::login();
if ($method === 'GET'  && $path === '/api/auth/me')    return AuthController::me();

if ($method === 'GET'  && $path === '/api/batches') return BatchController::index();
if ($method === 'POST' && $path === '/api/batches') return BatchController::create();
if ($method === 'PUT'  && route_matches('/api/batches/{id}', $path, $p)) return BatchController::update((int)$p['id']);
if ($method === 'DELETE' && route_matches('/api/batches/{id}', $path, $p)) return BatchController::delete((int)$p['id']);

if ($method === 'GET'  && $path === '/api/students') return StudentController::index();
if ($method === 'POST' && $path === '/api/students') return StudentController::create();
if ($method === 'PUT'  && route_matches('/api/students/{id}', $path, $p)) return StudentController::update((int)$p['id']);
if ($method === 'DELETE' && route_matches('/api/students/{id}', $path, $p)) return StudentController::delete((int)$p['id']);

if ($method === 'POST' && $path === '/api/attendance/mark') return AttendanceController::mark();
if ($method === 'GET'  && $path === '/api/attendance/batch-daily') return AttendanceController::batchDaily();

if ($method === 'GET'  && $path === '/api/reports/summary') return ReportController::summary();
if ($method === 'GET'  && route_matches('/api/reports/student/{id}/trend', $path, $p)) return ReportController::studentTrend((int)$p['id']);

if ($method === 'GET'  && $path === '/api/users') return UserController::index();
if ($method === 'POST' && $path === '/api/users') return UserController::create();
if ($method === 'PUT'  && route_matches('/api/users/{id}', $path, $p)) return UserController::update((int)$p['id']);
if ($method === 'DELETE' && route_matches('/api/users/{id}', $path, $p)) return UserController::delete((int)$p['id']);

json_response(['error' => 'Not Found', 'path' => $path], 404);
