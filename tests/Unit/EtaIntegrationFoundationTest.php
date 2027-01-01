<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/database/migrations/056_create_eta_integration_foundation.php';
require_once dirname(__DIR__, 2) . '/database/migrations/057_create_eta_tenant_configuration.php';
require_once dirname(__DIR__, 2) . '/database/migrations/058_create_eta_attempt_history.php';

use App\Repositories\EtaTenantConfigRepository;
use App\Services\Eta\EtaConfig;
use App\Services\Eta\EtaCredentialCipher;
use App\Services\Eta\EtaDocumentBuilder;
use App\Services\Eta\EtaSignatureService;
use PHPUnit\Framework\TestCase;

final class EtaIntegrationFoundationTest extends TestCase
{
    public function testMigrationAddsEtaFoundationIdempotently(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE branches (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE sales (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE tenants (id INTEGER PRIMARY KEY)');
        $db->exec('INSERT INTO tenants (id) VALUES (1)');

        $migration = new CreateEtaIntegrationFoundation($db);
        $migration->up();
        $migration->up();
        $tenantConfigurationMigration = new CreateEtaTenantConfiguration($db);
        $tenantConfigurationMigration->up();
        $tenantConfigurationMigration->up();
        $attemptHistoryMigration = new CreateEtaAttemptHistory($db);
        $attemptHistoryMigration->up();
        $attemptHistoryMigration->up();

        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'eta_documents'")->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM pragma_table_info('sales') WHERE name = 'eta_status'")->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM pragma_table_info('products') WHERE name = 'eta_item_code'")->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'eta_tenant_config'")->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'eta_submission_attempts'")->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $db->query("SELECT COUNT(*) FROM pragma_table_info('customers') WHERE name = 'eta_receiver_id'")->fetchColumn()
        );
    }

    public function testSerializerUsesEtaPropertyNamesAndArrayPrefix(): void
    {
        $db = new PDO('sqlite::memory:');
        $config = new EtaConfig();
        $builder = new EtaDocumentBuilder($db, $config);

        $serialized = $builder->serializeJsonDocument([
            'issuer' => ['type' => 'B'],
            'invoiceLines' => [
                ['description' => 'Widget'],
                ['description' => 'Service'],
            ],
        ]);

        self::assertSame(
            '"ISSUER""TYPE""B""INVOICELINES""INVOICELINES""DESCRIPTION""Widget""INVOICELINES""DESCRIPTION""Service"',
            $serialized
        );
    }

    public function testSigningFailsExplicitlyWithoutCertificateConfiguration(): void
    {
        $db = new PDO('sqlite::memory:');
        $config = new EtaConfig();
        $builder = new EtaDocumentBuilder($db, $config);
        $signature = new EtaSignatureService($config, $builder);

        $this->expectException(RuntimeException::class);
        $signature->sign(['documentType' => 'i']);
    }

    public function testSigningFailsClosedWhenCadesBesIsUnavailable(): void
    {
        if (
            function_exists('openssl_cms_sign')
            && defined('OPENSSL_CMS_CADES')
            && defined('OPENSSL_CMS_BINARY')
            && defined('OPENSSL_CMS_NOSMIMECAP')
            && defined('OPENSSL_ENCODING_DER')
        ) {
            self::markTestSkipped('This runtime exposes the CAdES-BES signing capability.');
        }

        $db = new PDO('sqlite::memory:');
        $config = new EtaConfig();
        $builder = new EtaDocumentBuilder($db, $config);
        $signature = new EtaSignatureService($config, $builder);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('تم إيقاف الإرسال');
        $signature->sign(['documentType' => 'i']);
    }

    public function testOAuthFailsExplicitlyWithoutClientCredentials(): void
    {
        $config = new EtaConfig();
        $oauth = new App\Services\Eta\EtaOAuthClient($config);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('بيانات اعتماد ETA غير مكتملة');
        $oauth->accessToken();
    }

    public function testCredentialEncryptionIsAuthenticatedAndTenantScoped(): void
    {
        $cipher = new EtaCredentialCipher(base64_encode(random_bytes(32)));
        $encrypted = $cipher->encrypt(7, 'client_secret', 'sensitive-value');

        self::assertNotSame('sensitive-value', $encrypted);
        self::assertSame('sensitive-value', $cipher->decrypt(7, 'client_secret', $encrypted));

        $this->expectException(RuntimeException::class);
        $cipher->decrypt(8, 'client_secret', $encrypted);
    }

    public function testDocumentBuilderRejectsMissingEtaItemCode(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE settings (tenant_id INTEGER, key_name TEXT, value TEXT)');
        $db->exec('CREATE TABLE sales (id INTEGER, tenant_id INTEGER, branch_id INTEGER,
                   customer_id INTEGER, invoice_number TEXT, sale_date TEXT,
                   total_amount REAL, net_total_amount REAL, discount_value REAL,
                   tax_rate REAL, tax_amount REAL, tax_inclusive INTEGER,
                   transaction_currency_code TEXT)');
        $db->exec('CREATE TABLE branches (id INTEGER, tenant_id INTEGER, name TEXT,
                   location TEXT, eta_branch_id TEXT)');
        $db->exec('CREATE TABLE customers (id INTEGER, tenant_id INTEGER, name TEXT,
                   tax_number TEXT, address TEXT, eta_receiver_type TEXT,
                   eta_governate TEXT, eta_region_city TEXT, eta_street TEXT,
                   eta_building_number TEXT, eta_postal_code TEXT, eta_country_code TEXT)');
        $db->exec('CREATE TABLE sales_items (id INTEGER, sale_id INTEGER, tenant_id INTEGER,
                   product_id INTEGER, unit_id INTEGER, conversion_factor REAL,
                   quantity REAL, sale_price REAL, discount_value REAL)');
        $db->exec('CREATE TABLE products (id INTEGER, tenant_id INTEGER, name TEXT,
                   eta_item_type TEXT, eta_item_code TEXT, eta_unit_type TEXT,
                   eta_tax_type TEXT, eta_tax_subtype TEXT, eta_tax_rate REAL)');
        $db->exec('CREATE TABLE units (id INTEGER, code TEXT)');
        $db->exec('CREATE TABLE tenants (id INTEGER PRIMARY KEY)');
        $db->exec('INSERT INTO tenants (id) VALUES (1)');
        (new CreateEtaTenantConfiguration($db))->up();
        (new CreateEtaAttemptHistory($db))->up();

        $db->exec("INSERT INTO settings VALUES (1, 'company.name', 'Test Company')");
        $db->exec("INSERT INTO sales VALUES (10, 1, 20, NULL, 'INV-1', '2026-12-11',
                   100, 100, 0, 14, 14, 0, 'EGP')");
        $db->exec("INSERT INTO branches VALUES (20, 1, 'Main', 'Cairo', '1234')");
        $db->exec("INSERT INTO sales_items VALUES (1, 10, 1, 30, 40, 1, 1, 100, 0)");
        $db->exec("INSERT INTO products VALUES (30, 1, 'Test Item', 'EGS', NULL,
                   'EA', 'T1', 'V009', 14)");
        $db->exec("INSERT INTO units VALUES (40, 'EA')");

        $_ENV['ETA_ENABLED'] = 'true';
        $_ENV['ETA_CONFIG_ENCRYPTION_KEY'] = base64_encode(random_bytes(32));
        $configRepository = new EtaTenantConfigRepository(
            $db,
            new EtaCredentialCipher($_ENV['ETA_CONFIG_ENCRYPTION_KEY'])
        );
        $configRepository->save(1, 1, [
            'enabled' => true,
            'environment' => 'preproduction',
            'client_id' => 'test-client',
            'client_secret' => 'test-secret',
            'registration_number' => '123456789',
            'registration_name' => 'Test Company',
            'activity_code' => '9478',
            'on_behalf_of' => '',
            'certificate_p12' => 'test-certificate',
            'certificate_password' => 'test-password',
            'address_country' => 'EG',
            'address_governate' => 'Cairo',
            'address_region_city' => 'Cairo',
            'address_street' => 'Test Street',
            'address_building_number' => '10',
            'address_postal_code' => '',
            'person_receiver_min_amount' => 1000,
        ]);

        $builder = new EtaDocumentBuilder($db, new EtaConfig($db, 1));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('EGS/GS1');
        $builder->buildInvoice(1, 10);
    }
}
