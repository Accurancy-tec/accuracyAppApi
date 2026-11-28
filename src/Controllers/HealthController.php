<?php

/**
 * GET saude: public check of the hosting, with no secrets and no error details: the PHP version,
 * the PostgreSQL driver and whether the database answers. HTTP 503 when something is missing.
 */
function healthController(): void
{
    $hasDriver = extension_loaded("pdo_pgsql");
    $database = $hasDriver && isDatabaseReachable();

    http_response_code($database ? 200 : 503);
    echo json_encode([
        "success" => $database,
        "php" => PHP_VERSION,
        "pdo_pgsql" => $hasDriver,
        "banco" => $database,
    ]);
}

/** Short connection with the same settings as database/conexao.php, running SELECT 1. */
function isDatabaseReachable(): bool
{
    try {
        $autoload = __DIR__ . "/../../vendor/autoload.php";
        if (!is_file($autoload)) {
            return false;
        }
        require_once $autoload;
        Dotenv\Dotenv::createImmutable(__DIR__ . "/../..")->safeLoad();

        $connection = new PDO(
            "pgsql:host=" . ($_ENV["DB_HOST"] ?? "") . ";port=" . ($_ENV["DB_PORT"] ?? "")
                . ";dbname=" . ($_ENV["DB_NAME"] ?? "") . ";connect_timeout=5",
            $_ENV["DB_USER"] ?? "",
            $_ENV["DB_PASSWORD"] ?? "",
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
        );

        return (int) $connection->query("SELECT 1")->fetchColumn() === 1;
    } catch (Throwable) {
        return false;
    }
}
