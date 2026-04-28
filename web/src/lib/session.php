<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

// 0.5p: Sessions are stored in Redis so any web replica can read/write the
// same session â€” proves session preservation between web replicas.
ini_set('session.save_handler', 'redis');
ini_set('session.save_path', sprintf('tcp://%s:%s', env('REDIS_HOST', 'redis'), env('REDIS_PORT', '6379')));
ini_set('session.gc_maxlifetime', '3600');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) {
        header('Location: /login.php');
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): void {
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(400);
        die('Invalid CSRF token');
    }
}
