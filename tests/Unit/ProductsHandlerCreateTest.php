<?php

declare(strict_types=1);

use App\Handlers\ProductsHandler;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;

final class ProductsHandlerCreateTest extends TestCase
{
    public function testCreateInsertsProductCodeBeforeFinalizingGeneratedSku(): void
    {
        $db = $this->createDatabase();

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Test product',
                'sale_price' => 10,
                'product_type' => 'stock',
            ]);

        $response = (new ProductsHandler($db))->create($request, new Response());
        $product = $db->query('SELECT product_code FROM products WHERE id = 1')->fetch(PDO::FETCH_ASSOC);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('PRD-000001', $product['product_code']);
    }

    public function testCreateStoresBlankOptionalNumericFieldsAsNull(): void
    {
        $db = $this->createDatabase();
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Test product',
                'sale_price' => 10,
                'purchase_price' => 1,
                'min_sale_price' => '',
                'min_quantity' => '',
                'product_type' => 'stock',
            ]);

        $response = (new ProductsHandler($db))->create($request, new Response());
        $product = $db->query('SELECT min_sale_price, min_quantity FROM products WHERE id = 1')->fetch(PDO::FETCH_ASSOC);

        self::assertSame(200, $response->getStatusCode());
        self::assertNull($product['min_sale_price']);
        self::assertNull($product['min_quantity']);
    }

    public function testCreatePersistsEtaProductMappings(): void
    {
        $db = $this->createDatabase();
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'ETA product',
                'sale_price' => 10,
                'etaItemType' => 'EGS',
                'etaItemCode' => 'EG-123',
                'etaUnitType' => 'EA',
                'etaTaxType' => 'T1',
                'etaTaxSubtype' => 'V009',
                'etaTaxRate' => 14,
            ]);

        $response = (new ProductsHandler($db))->create($request, new Response());
        $product = $db->query(
            'SELECT eta_item_type, eta_item_code, eta_unit_type, eta_tax_type, eta_tax_subtype, eta_tax_rate
             FROM products WHERE id = 1'
        )->fetch(PDO::FETCH_ASSOC);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('EGS', $product['eta_item_type']);
        self::assertSame('EG-123', $product['eta_item_code']);
        self::assertSame('EA', $product['eta_unit_type']);
        self::assertSame('T1', $product['eta_tax_type']);
        self::assertSame('V009', $product['eta_tax_subtype']);
        self::assertSame(14.0, (float) $product['eta_tax_rate']);
    }

    public function testCreatePreservesOfficialEtaSubtypeCasing(): void
    {
        $db = $this->createDatabase();
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'ETA product',
                'sale_price' => 10,
                'etaItemType' => 'EGS',
                'etaItemCode' => 'EG-123',
                'etaUnitType' => 'EA',
                'etaTaxType' => 'T7',
                'etaTaxSubtype' => 'ENT01',
                'etaTaxRate' => 10,
            ]);

        $response = (new ProductsHandler($db))->create($request, new Response());
        $subtype = $db->query('SELECT eta_tax_subtype FROM products WHERE id = 1')->fetchColumn();
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Ent01', $subtype);
    }

    public function testCreateRejectsAnEtaTaxSubtypeForTheWrongTaxType(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Invalid ETA tax mapping',
                'sale_price' => 10,
                'etaTaxType' => 'T7',
                'etaTaxSubtype' => 'Tbl01',
            ]);

        $response = (new ProductsHandler($this->createDatabase()))->create($request, new Response());

        self::assertSame(422, $response->getStatusCode());
    }

    public function testCreateRejectsIncompleteEtaProductMapping(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Incomplete ETA product',
                'sale_price' => 10,
                'etaItemType' => 'EGS',
                'etaItemCode' => 'EG-123',
            ]);

        $response = (new ProductsHandler($this->createDatabase()))->create($request, new Response());

        self::assertSame(422, $response->getStatusCode());
    }

    public function testSerialTrackedOpeningBalanceCannotAssignOneSerialToMultipleUnits(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Serial-tracked product',
                'sale_price' => 10,
                'product_type' => 'stock',
                'has_serial_number' => true,
                'default_serial_number' => 'SERIAL-001',
                'branch_assignments' => [
                    'branch_ids' => [1],
                    'initial_quantity' => 2,
                    'initial_unit_cost' => 5,
                ],
            ]);

        $response = (new ProductsHandler($this->createDatabase()))->create($request, new Response());

        self::assertSame(422, $response->getStatusCode());
    }

    public function testSerialTrackedOpeningBalanceRejectsDuplicateSerials(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Serial-tracked product',
                'sale_price' => 10,
                'product_type' => 'stock',
                'has_serial_number' => true,
                'default_serial_number' => 'SERIAL-001',
                'branch_assignments' => [
                    'branch_ids' => [1],
                    'initial_quantity' => 2,
                    'initial_unit_cost' => 5,
                    'serial_numbers' => ['SERIAL-001', 'SERIAL-001'],
                ],
            ]);

        $response = (new ProductsHandler($this->createDatabase()))->create($request, new Response());

        self::assertSame(422, $response->getStatusCode());
    }

    public function testExpiryTrackedOpeningBalanceRequiresAnExpiryDate(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/products')
            ->withAttribute('tenant_id', 4)
            ->withParsedBody([
                'name' => 'Expiry-tracked product',
                'sale_price' => 10,
                'product_type' => 'stock',
                'has_expiry_date' => true,
                'branch_assignments' => [
                    'branch_ids' => [1],
                    'initial_quantity' => 2,
                    'initial_unit_cost' => 5,
                ],
            ]);

        $response = (new ProductsHandler($this->createDatabase()))->create($request, new Response());

        self::assertSame(422, $response->getStatusCode());
    }

    private function createDatabase(): PDO
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_code TEXT NOT NULL,
                name TEXT NOT NULL,
                sale_price NUMERIC NOT NULL,
                purchase_price NUMERIC,
                min_sale_price NUMERIC,
                fixed_discount_percentage NUMERIC NOT NULL DEFAULT 0,
                min_quantity NUMERIC,
                description TEXT,
                active INTEGER NOT NULL,
                category_id INTEGER,
                barcode TEXT,
                unit_id INTEGER,
                has_expiry_date INTEGER NOT NULL DEFAULT 0,
                has_serial_number INTEGER NOT NULL DEFAULT 0,
                has_batch_number INTEGER NOT NULL DEFAULT 0,
                tenant_id INTEGER NOT NULL,
                product_type TEXT NOT NULL,
                default_expiry_date TEXT,
                default_batch_number TEXT,
                default_serial_number TEXT,
                eta_item_type TEXT,
                eta_item_code TEXT,
                eta_unit_type TEXT,
                eta_tax_type TEXT,
                eta_tax_subtype TEXT,
                eta_tax_rate NUMERIC
            )'
        );

        return $db;
    }
}
