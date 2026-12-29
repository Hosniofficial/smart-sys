<?php
require_once __DIR__ . '/bootstrap.php';

use App\Services\DatabaseSslOptions;

/**
 * PDO connection factory.
 *
 * The container binds PDO::class to this class and reads only the `pdo` property.
 * Tenant scoping is enforced explicitly by handlers/services (every query filters
 * on tenant_id), not by implicit session-based injection — this class deliberately
 * exposes a raw PDO so callers always state their tenant/branch scope.
 */
class Database {
    public $pdo;

    public function __construct() {
        try {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $port = $_ENV['DB_PORT'] ?? '3306';
            $db   = $_ENV['DB_DATABASE'] ?? 'inventory';
            $user = $_ENV['DB_USERNAME'] ?? 'root';
            $pass = $_ENV['DB_PASSWORD'] ?? '';
            $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

            $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            $sslMode = (string) ($_ENV['DB_SSL_MODE'] ?? getenv('DB_SSL_MODE') ?: '');
            $sslCa = (string) ($_ENV['DB_SSL_CA'] ?? getenv('DB_SSL_CA') ?: '');
            $options = DatabaseSslOptions::mergeInto($options, $sslMode, $sslCa);

            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', 0, $e);
        }
    }
}
