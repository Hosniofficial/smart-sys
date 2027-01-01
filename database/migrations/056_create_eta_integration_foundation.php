<?php

declare(strict_types=1);

/**
 * Creates the persisted state required to isolate ETA document submission
 * and validation from the ERP's internal sales lifecycle.
 */
final class CreateEtaIntegrationFoundation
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
                CREATE TABLE IF NOT EXISTS eta_documents (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id INTEGER NOT NULL,
                    source_type VARCHAR(32) NOT NULL,
                    source_id INTEGER NOT NULL,
                    document_type VARCHAR(8) NOT NULL,
                    document_version VARCHAR(16) NOT NULL,
                    internal_id VARCHAR(255) NOT NULL,
                    idempotency_key VARCHAR(128) NOT NULL,
                    eta_uuid VARCHAR(64) DEFAULT NULL,
                    eta_long_id VARCHAR(128) DEFAULT NULL,
                    submission_uuid VARCHAR(64) DEFAULT NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'draft',
                    validation_status VARCHAR(32) DEFAULT NULL,
                    payload_json TEXT DEFAULT NULL,
                    signed_payload_json TEXT DEFAULT NULL,
                    validation_results_json TEXT DEFAULT NULL,
                    error_json TEXT DEFAULT NULL,
                    submitted_at TEXT DEFAULT NULL,
                    completed_at TEXT DEFAULT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (tenant_id, source_type, source_id),
                    UNIQUE (tenant_id, internal_id),
                    UNIQUE (tenant_id, idempotency_key)
                )
            ");
        } else {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS eta_documents (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    tenant_id INT NOT NULL,
                    source_type VARCHAR(32) NOT NULL,
                    source_id INT NOT NULL,
                    document_type VARCHAR(8) NOT NULL,
                    document_version VARCHAR(16) NOT NULL,
                    internal_id VARCHAR(255) NOT NULL,
                    idempotency_key VARCHAR(128) NOT NULL,
                    eta_uuid VARCHAR(64) DEFAULT NULL,
                    eta_long_id VARCHAR(128) DEFAULT NULL,
                    submission_uuid VARCHAR(64) DEFAULT NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'draft',
                    validation_status VARCHAR(32) DEFAULT NULL,
                    payload_json LONGTEXT DEFAULT NULL,
                    signed_payload_json LONGTEXT DEFAULT NULL,
                    validation_results_json LONGTEXT DEFAULT NULL,
                    error_json LONGTEXT DEFAULT NULL,
                    submitted_at DATETIME DEFAULT NULL,
                    completed_at DATETIME DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_eta_source (tenant_id, source_type, source_id),
                    UNIQUE KEY uq_eta_internal_id (tenant_id, internal_id),
                    UNIQUE KEY uq_eta_idempotency (tenant_id, idempotency_key),
                    KEY idx_eta_submission (tenant_id, submission_uuid),
                    KEY idx_eta_uuid (tenant_id, eta_uuid),
                    KEY idx_eta_status (tenant_id, status),
                    CONSTRAINT fk_eta_documents_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        $this->ensureColumn('branches', 'eta_branch_id', "VARCHAR(64) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_receiver_type', "VARCHAR(8) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_governate', "VARCHAR(100) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_region_city', "VARCHAR(100) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_street', "VARCHAR(255) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_building_number', "VARCHAR(100) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_postal_code', "VARCHAR(20) DEFAULT NULL");
        $this->ensureColumn('customers', 'eta_country_code', "CHAR(2) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_item_type', "VARCHAR(8) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_item_code', "VARCHAR(255) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_unit_type', "VARCHAR(32) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_tax_type', "VARCHAR(16) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_tax_subtype', "VARCHAR(16) DEFAULT NULL");
        $this->ensureColumn('products', 'eta_tax_rate', "DECIMAL(7,4) DEFAULT NULL");
        $this->ensureColumn('sales', 'eta_status', "VARCHAR(32) NOT NULL DEFAULT 'not_submitted'");
        $this->ensureColumn('sales', 'eta_uuid', "VARCHAR(64) DEFAULT NULL");
        $this->ensureColumn('sales', 'eta_submission_uuid', "VARCHAR(64) DEFAULT NULL");
        $this->ensureColumn('sales', 'eta_validation_status', "VARCHAR(32) DEFAULT NULL");
        $this->ensureColumn('sales', 'eta_last_error', "TEXT DEFAULT NULL");
        $this->ensureColumn('sales', 'eta_updated_at', "DATETIME DEFAULT NULL");
    }

    public function down(): void
    {
        echo "No rollback: ETA audit records and document references are retained for compliance.\n";
    }

    private function ensureColumn(string $table, string $column, string $definition): void
    {
        $escapedTable = str_replace('`', '``', $table);
        $escapedColumn = str_replace('`', '``', $column);
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $tableExists = (int) $this->pdo->query(
                "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = " .
                $this->pdo->quote($table)
            )->fetchColumn();
            if ($tableExists === 0) {
                return;
            }
        } else {
            $tableExistsStmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
            );
            $tableExistsStmt->execute([$table]);
            if ((int) $tableExistsStmt->fetchColumn() === 0) {
                return;
            }
        }
        if ($driver === 'sqlite') {
            $columns = $this->pdo->query("PRAGMA table_info(`{$escapedTable}`)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $row) {
                if ((string) ($row['name'] ?? '') === $column) {
                    return;
                }
            }
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $stmt->execute([$table, $column]);
            if ((int) $stmt->fetchColumn() > 0) {
                return;
            }
        }
        $this->pdo->exec("ALTER TABLE `{$escapedTable}` ADD COLUMN `{$escapedColumn}` {$definition}");
    }
}
