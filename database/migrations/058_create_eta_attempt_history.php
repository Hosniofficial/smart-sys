<?php

declare(strict_types=1);

final class CreateEtaAttemptHistory
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function up(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS eta_submission_attempts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id INTEGER NOT NULL,
                    eta_document_id INTEGER NOT NULL,
                    attempt_number INTEGER NOT NULL,
                    operation VARCHAR(24) NOT NULL,
                    status VARCHAR(32) NOT NULL,
                    http_status INTEGER DEFAULT NULL,
                    request_fingerprint VARCHAR(64) DEFAULT NULL,
                    response_json TEXT DEFAULT NULL,
                    error_message TEXT DEFAULT NULL,
                    started_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    completed_at TEXT DEFAULT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (eta_document_id, attempt_number),
                    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
                )
            ");
            $this->ensureCustomerReceiverId();
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS eta_submission_attempts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tenant_id INT NOT NULL,
                eta_document_id BIGINT UNSIGNED NOT NULL,
                attempt_number INT NOT NULL,
                operation VARCHAR(24) NOT NULL,
                status VARCHAR(32) NOT NULL,
                http_status SMALLINT UNSIGNED DEFAULT NULL,
                request_fingerprint CHAR(64) DEFAULT NULL,
                response_json LONGTEXT DEFAULT NULL,
                error_message TEXT DEFAULT NULL,
                started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                completed_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_eta_attempt_number (eta_document_id, attempt_number),
                KEY idx_eta_attempt_tenant_document (tenant_id, eta_document_id, id),
                CONSTRAINT fk_eta_attempt_tenant
                    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->ensureCustomerReceiverId();
    }

    public function down(): void
    {
        echo "No automatic rollback: ETA submission history is retained for auditability.\n";
    }

    private function ensureCustomerReceiverId(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $columns = $this->pdo->query("PRAGMA table_info('customers')")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $column) {
                if ((string) ($column['name'] ?? '') === 'eta_receiver_id') {
                    return;
                }
            }
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $stmt->execute(['customers', 'eta_receiver_id']);
            if ((int) $stmt->fetchColumn() > 0) {
                return;
            }
        }
        $this->pdo->exec('ALTER TABLE customers ADD COLUMN eta_receiver_id VARCHAR(64) DEFAULT NULL');
    }
}
