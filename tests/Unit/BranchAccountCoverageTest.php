<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use App\Handlers\BranchInventoryReportHandler;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;

final class BranchAccountCoverageTest extends TestCase
{
    public function testCoverageSeparatesActiveInactiveAndUnlinkedActiveBranchesInApiResponse(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE branches (
            id INTEGER PRIMARY KEY, tenant_id INTEGER, name TEXT, location TEXT, phone TEXT,
            email TEXT, description TEXT, account_id INTEGER, cost_center_id INTEGER,
            active INTEGER, created_at TEXT
        )');
        $db->exec("INSERT INTO branches VALUES
            (1, 5, 'Active linked', NULL, NULL, NULL, NULL, 11, NULL, 1, '2026-11-01'),
            (2, 5, 'Active unlinked', NULL, NULL, NULL, NULL, 0, NULL, 1, '2026-11-02'),
            (3, 5, 'Inactive', NULL, NULL, NULL, NULL, 0, NULL, 0, '2026-11-03')");

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/v1/branches/reports/account-coverage')
            ->withAttribute('tenant_id', 5);
        $response = (new BranchInventoryReportHandler($db))->branchesAccountCoverage($request, new Response(), []);
        $body = json_decode((string) $response->getBody(), true);
        $data = $body['data'] ?? [];

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('success', $body['status'] ?? null);
        self::assertSame(2, $data['activeCount'] ?? null);
        self::assertSame(1, $data['inactiveCount'] ?? null);
        self::assertSame(2, $data['totalBranches'] ?? null);
        self::assertSame(1, $data['missingCount'] ?? null);
        self::assertSame([2], array_column($data['missingBranches'] ?? [], 'id'));
        self::assertEquals(50, $data['coveragePct'] ?? null);
    }

    public function testSharedModalAndAlertComponentsExposeDialogAccessibility(): void
    {
        $baseModal = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/components/BaseModal.vue');
        $alert = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/components/common/AlertComponent.vue');
        self::assertNotFalse($baseModal);
        self::assertNotFalse($alert);
        self::assertStringContainsString('role="dialog"', $baseModal);
        self::assertStringContainsString('aria-modal="true"', $baseModal);
        self::assertStringContainsString(':aria-labelledby="!ariaLabel && $slots.header ? dialogTitleId : undefined"', $baseModal);
        self::assertStringContainsString('handleFocusTrap', $baseModal);
        self::assertStringContainsString('previousBodyOverflow', $baseModal);
        self::assertStringContainsString('role="dialog"', $alert);
        self::assertStringContainsString('aria-modal="true"', $alert);
        self::assertStringContainsString('dialogRef.value?.focus()', $alert);
    }

    public function testGlobalToastBridgeIsMountedFromApp(): void
    {
        $app = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/App.vue');
        self::assertNotFalse($app);
        self::assertStringContainsString('window.showToast =', $app);
        self::assertStringContainsString('uiStore.addToast', $app);
        self::assertStringContainsString('delete window.showToast', $app);
    }

    public function testReportPanelsAndBranchActionsUseAConsistentVisualScale(): void
    {
        $style = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/style.css');
        $accounting = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/views/reports/AccountingReports.vue');
        $branch = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/views/branches/BranchManagement.vue');
        self::assertNotFalse($style);
        self::assertNotFalse($accounting);
        self::assertNotFalse($branch);
        self::assertStringContainsString('--app-surface-dark: #1e293b', $style);
        self::assertStringContainsString('ملخص قائمة الدخل', $accounting);
        self::assertStringContainsString('bg-white border border-slate-200 rounded-xl p-6', $accounting);
        self::assertStringContainsString('rounded-md bg-blue-600', $branch);
    }

    public function testAccountingCoverageUiShowsActiveAndInactiveSeparately(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/SmartSys-Frontend/src/views/reports/AccountingReports.vue');
        self::assertNotFalse($source);
        self::assertStringContainsString('coverage.activeCount ?? coverage.totalBranches', $source);
        self::assertStringContainsString('coverage.inactiveCount ?? 0', $source);
        self::assertStringContainsString('غير مرتبطة', $source);
    }
}
