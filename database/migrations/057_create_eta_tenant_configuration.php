<?php

declare(strict_types=1);

final class CreateEtaTenantConfiguration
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
                CREATE TABLE IF NOT EXISTS eta_tenant_config (
                    tenant_id INTEGER PRIMARY KEY,
                    enabled INTEGER NOT NULL DEFAULT 0,
                    environment VARCHAR(20) NOT NULL DEFAULT 'preproduction',
                    client_id VARCHAR(255) NOT NULL,
                    client_secret_encrypted TEXT NOT NULL,
                    registration_number VARCHAR(64) NOT NULL,
                    registration_name VARCHAR(255) NOT NULL,
                    activity_code VARCHAR(32) NOT NULL,
                    on_behalf_of VARCHAR(64) DEFAULT NULL,
                    certificate_p12_encrypted TEXT NOT NULL,
                    certificate_password_encrypted TEXT NOT NULL,
                    address_country CHAR(2) NOT NULL DEFAULT 'EG',
                    address_governate VARCHAR(100) NOT NULL,
                    address_region_city VARCHAR(100) NOT NULL,
                    address_street VARCHAR(255) NOT NULL,
                    address_building_number VARCHAR(100) NOT NULL,
                    address_postal_code VARCHAR(20) DEFAULT NULL,
                    person_receiver_min_amount DECIMAL(15,2) DEFAULT NULL,
                    updated_by INTEGER DEFAULT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
                )
            ");
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS eta_tenant_config (
                tenant_id INT NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 0,
                environment VARCHAR(20) NOT NULL DEFAULT 'preproduction',
                client_id VARCHAR(255) NOT NULL,
                client_secret_encrypted LONGTEXT NOT NULL,
                registration_number VARCHAR(64) NOT NULL,
                registration_name VARCHAR(255) NOT NULL,
                activity_code VARCHAR(32) NOT NULL,
                on_behalf_of VARCHAR(64) DEFAULT NULL,
                certificate_p12_encrypted LONGTEXT NOT NULL,
                certificate_password_encrypted TEXT NOT NULL,
                address_country CHAR(2) NOT NULL DEFAULT 'EG',
                address_governate VARCHAR(100) NOT NULL,
                address_region_city VARCHAR(100) NOT NULL,
                address_street VARCHAR(255) NOT NULL,
                address_building_number VARCHAR(100) NOT NULL,
                address_postal_code VARCHAR(20) DEFAULT NULL,
                person_receiver_min_amount DECIMAL(15,2) DEFAULT NULL,
                updated_by INT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (tenant_id),
                CONSTRAINT fk_eta_tenant_config_tenant
                    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
                KEY idx_eta_tenant_config_enabled (enabled, environment)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        echo "No automatic rollback: ETA credentials and audit-related configuration must be retained for review.\n";
    }
}
