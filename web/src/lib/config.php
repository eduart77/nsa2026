<?php
declare(strict_types=1);

function env(string $key, ?string $default = null): string {
    $v = getenv($key);
    if ($v === false || $v === '') {
        if ($default === null) {
            throw new RuntimeException("Missing required env var: {$key}");
        }
        return $default;
    }
    return $v;
}
