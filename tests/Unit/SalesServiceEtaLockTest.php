<?php

declare(strict_types=1);

use App\Services\SalesService;
use PHPUnit\Framework\TestCase;

final class SalesServiceEtaLockTest extends TestCase
{
    public function testUnknownSubmissionLocksTheSale(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE sales (id INTEGER, tenant_id INTEGER, eta_status TEXT, eta_uuid TEXT)');
        $db->exec('CREATE TABLE eta_documents (
            id INTEGER PRIMARY KEY,
            tenant_id INTEGER,
            source_type TEXT,
            source_id INTEGER,
            status TEXT
        )');
        $db->exec("INSERT INTO sales VALUES (10, 4, 'submission_unknown', NULL)");
        $db->exec("INSERT INTO eta_documents VALUES (1, 4, 'sale', 10, 'submission_unknown')");

        self::assertTrue($this->isSaleLockedByEta(new SalesService($db), 4, 10));
    }

    public function testMissingEtaMigrationLeavesLegacySaleUnlocked(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        self::assertFalse($this->isSaleLockedByEta(new SalesService($db), 4, 10));
    }

    public function testEtaSchemaLookupErrorsAreNotTreatedAsUnlocked(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE sales (id INTEGER, tenant_id INTEGER, eta_status TEXT, eta_uuid TEXT)');
        $db->exec('CREATE TABLE eta_documents (id INTEGER)');

        $this->expectException(PDOException::class);
        $this->isSaleLockedByEta(new SalesService($db), 4, 10);
    }

    private function isSaleLockedByEta(SalesService $service, int $tenantId, int $saleId): bool
    {
        $method = new ReflectionMethod(SalesService::class, 'isSaleLockedByEta');
        $method->setAccessible(true);

        return $method->invoke($service, $tenantId, $saleId);
    }
}
