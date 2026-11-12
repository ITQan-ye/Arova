<?php
/**
 * AROVA — Database Connection Manager (PDO)
 * Provides a single, secure, re-usable PDO connection instance.
 */

// Prevent direct script execution if accessed outside root
defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

/**
 * Returns the shared PDO database connection.
 *
 * @return PDO
 * @throws RuntimeException If connection fails
 */
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $dbname = getenv('DB_NAME') ?: 'AROVA_db';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            // Log full error for admin/developer, never display raw database credentials/errors to users
            error_log("[AROVA DB Error] " . $e->getMessage());
            throw new RuntimeException("عذراً، تعذر الاتصال بقاعدة البيانات في الوقت الحالي. يرجى المحاولة لاحقاً.");
        }
    }

    return $pdo;
}

