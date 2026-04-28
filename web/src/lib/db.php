<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/**
 * Two PDO handles:
 *  - master: writes go here (1p replication: master/slave demo)
 *  - slave : reads can go here when we want to prove replication works
 *            (defaults to master if the slave isn't reachable yet)
 */
function pdo_master(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', env('DB_MASTER_HOST'), env('DB_NAME')),
            env('DB_USER'),
            env('DB_PASSWORD'),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function pdo_slave(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = env('DB_SLAVE_HOST', env('DB_MASTER_HOST'));
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, env('DB_NAME')),
                env('DB_USER'),
                env('DB_PASSWORD'),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 2,
                ]
            );
        } catch (Throwable $e) {
            // Fall back to master if slave isn't ready yet
            $pdo = pdo_master();
        }
    }
    return $pdo;
}
