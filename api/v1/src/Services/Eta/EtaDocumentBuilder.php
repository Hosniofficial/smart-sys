<?php

declare(strict_types=1);

namespace App\Services\Eta;

use PDO;

final class EtaDocumentBuilder
{
    private PDO $db;
    private EtaConfig $config;

    public function __construct(PDO $db, EtaConfig $config)
    {
        $this->db = $db;
        $this->config = $config;
    }

    public function buildInvoice(int $tenantId, int $saleId): array
    {
        $saleStmt = $this->db->prepare(
            'SELECT * FROM sales WHERE id = ? AND tenant_id = ? LIMIT 1'
        );
        $saleStmt->execute([$saleId, $tenantId]);
        $sale = $saleStmt->fetch(PDO::FETCH_ASSOC);
        if (!$sale) {
            throw new \DomainException('فاتورة المبيعات المطلوبة غير موجودة لهذا المستأجر.');
        }

        $registrationNumber = $this->config->registrationNumber();
        $activityCode = $this->config->activityCode();
        $companyName = $this->config->registrationName();
        if ($registrationNumber === '' || $companyName === '' || $activityCode === '') {
            throw new \DomainException('بيانات تسجيل الممول واسمه المسجل ورمز نشاطه غير مكتملة في إعدادات ETA.');
        }

        $branchId = (int) ($sale['branch_id'] ?? 0);
        $branch = null;
        if ($branchId > 0) {
            $branchStmt = $this->db->prepare(
                'SELECT name, location, eta_branch_id FROM branches WHERE id = ? AND tenant_id = ? LIMIT 1'
            );
            $branchStmt->execute([$branchId, $tenantId]);
            $branch = $branchStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $etaBranchId = trim((string) ($branch['eta_branch_id'] ?? ''));
        if ($etaBranchId === '') {
            throw new \DomainException('يلزم ربط الفرع برمز فرع ETA المعتمد في ملفه الشخصي.');
        }

        $issuerAddress = $this->config->companyAddress();
        if (
            $issuerAddress['governate'] === ''
            || $issuerAddress['regionCity'] === ''
            || $issuerAddress['street'] === ''
            || $issuerAddress['buildingNumber'] === ''
        ) {
            throw new \DomainException('بيانات عنوان الممول النافية لاكتمال مستند ETA غير مكتملة.');
        }

        $receiverType = 'P';
        $receiverId = '';
        $receiverName = '';
        $receiverAddress = null;
        $customerId = (int) ($sale['customer_id'] ?? 0);
        if ($customerId > 0) {
            $customerStmt = $this->db->prepare(
                'SELECT name, tax_number, address, eta_receiver_type, eta_receiver_id,
                        eta_governate, eta_region_city, eta_street,
                        eta_building_number, eta_postal_code, eta_country_code
                 FROM customers
                 WHERE id = ? AND tenant_id = ?
                 LIMIT 1'
            );
            $customerStmt->execute([$customerId, $tenantId]);
            $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
            if (!$customer) {
                throw new \DomainException('العميل المرتبط بالفاتورة غير موجود لهذا المستأجر.');
            }

            $taxNumber = trim((string) ($customer['tax_number'] ?? ''));
            $configuredReceiverType = strtoupper(trim((string) ($customer['eta_receiver_type'] ?? '')));
            $receiverType = $configuredReceiverType !== ''
                ? $configuredReceiverType
                : ($taxNumber !== '' ? 'B' : 'P');
            if (!in_array($receiverType, ['B', 'P', 'F'], true)) {
                throw new \DomainException('نوع مستلم ETA للعميل غير صالح؛ القيم المقبولة B أو P أو F.');
            }

            $receiverId = $receiverType === 'B'
                ? $taxNumber
                : trim((string) ($customer['eta_receiver_id'] ?? ''));
            $receiverName = trim((string) ($customer['name'] ?? ''));
            $country = strtoupper(trim((string) ($customer['eta_country_code'] ?? 'EG'))) ?: 'EG';
            $addressFields = [
                'country' => $country,
                'governate' => trim((string) ($customer['eta_governate'] ?? '')),
                'regionCity' => trim((string) ($customer['eta_region_city'] ?? '')),
                'street' => trim((string) ($customer['eta_street'] ?? '')),
                'buildingNumber' => trim((string) ($customer['eta_building_number'] ?? '')),
                'postalCode' => trim((string) ($customer['eta_postal_code'] ?? '')),
            ];
            if (
                $addressFields['governate'] !== ''
                && $addressFields['regionCity'] !== ''
                && $addressFields['street'] !== ''
                && $addressFields['buildingNumber'] !== ''
            ) {
                $receiverAddress = $addressFields;
            }

            if ($receiverType === 'B') {
                if ($receiverId === '' || $receiverName === '' || $receiverAddress === null || $country !== 'EG') {
                    throw new \DomainException('مستلم الشركة يحتاج رقم تسجيل واسمًا وعنوانًا مصريًا كاملًا.');
                }
            } elseif ($receiverType === 'F' && (
                $receiverId === '' || $receiverName === '' || $receiverAddress === null || $country === 'EG'
            )) {
                throw new \DomainException('المستلم الأجنبي يحتاج رقم تعريف واسمًا وعنوانًا أجنبيًا كاملًا.');
            }
        }

        $itemStmt = $this->db->prepare(
            'SELECT si.*, p.name AS product_name, p.eta_item_type, p.eta_item_code,
                    p.eta_unit_type, p.eta_tax_type, p.eta_tax_subtype, p.eta_tax_rate,
                    u.code AS unit_code
             FROM sales_items si
             JOIN products p ON p.id = si.product_id AND p.tenant_id = si.tenant_id
             LEFT JOIN units u ON u.id = si.unit_id
             WHERE si.sale_id = ? AND si.tenant_id = ?
             ORDER BY si.id'
        );
        $itemStmt->execute([$saleId, $tenantId]);
        $saleItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        if ($saleItems === []) {
            throw new \DomainException('لا توجد أصناف في فاتورة المبيعات المطلوبة.');
        }

        $invoiceLines = [];
        $totalSalesAmount = 0.0;
        $totalItemsDiscountAmount = 0.0;
        $netAmount = 0.0;
        $taxTotals = [];
        $lineDiscountGross = 0.0;

        $taxRateHeader = (float) ($sale['tax_rate'] ?? 0);
        $taxInclusive = (bool) ((int) ($sale['tax_inclusive'] ?? 0));

        foreach ($saleItems as $index => $item) {
            $itemType = strtoupper(trim((string) ($item['eta_item_type'] ?? '')));
            $itemCode = trim((string) ($item['eta_item_code'] ?? ''));
            $unitType = trim((string) ($item['eta_unit_type'] ?? $item['unit_code'] ?? ''));
            if (!in_array($itemType, ['GS1', 'EGS'], true) || $itemCode === '') {
                throw new \DomainException('الصنف #' . ((int) $index + 1) . ' يحتاج EGS/GS1 code ونوع كود صالحًا.');
            }
            if ($unitType === '') {
                throw new \DomainException('الصنف #' . ((int) $index + 1) . ' يحتاج وحدة قياس مطابقة لكود وحدة ETA.');
            }

            $quantity = (float) $item['quantity'] * (float) $item['conversion_factor'];
            if ($quantity <= 0) {
                throw new \DomainException('كمية بند الفاتورة يجب أن تكون أكبر من صفر.');
            }

            $storedUnitPrice = (float) $item['sale_price'];
            $itemTaxRate = (float) ($item['eta_tax_rate'] ?? $taxRateHeader);
            if (!is_finite($itemTaxRate) || $itemTaxRate < 0 || $itemTaxRate > 100) {
                throw new \DomainException('نسبة ضريبة ETA للصنف #' . ((int) $index + 1) . ' غير صالحة.');
            }
            $effectiveUnitPrice = $taxInclusive && $itemTaxRate > 0
                ? $storedUnitPrice / (1 + ($itemTaxRate / 100))
                : $storedUnitPrice;

            $salesTotal = round($quantity * $effectiveUnitPrice, 5);
            $storedLineDiscount = (float) $item['discount_value'];
            $lineDiscountGross += $storedLineDiscount;
            $itemsDiscount = $taxInclusive && $itemTaxRate > 0
                ? round($storedLineDiscount / (1 + ($itemTaxRate / 100)), 5)
                : round($storedLineDiscount, 5);
            $netTotal = round($salesTotal - $itemsDiscount, 5);

            $taxableItems = [];
            $lineTaxes = 0.0;
            $taxType = strtoupper(trim((string) ($item['eta_tax_type'] ?? '')));
            $taxSubtype = trim((string) ($item['eta_tax_subtype'] ?? ''));
            if ($taxType === '' || $taxSubtype === '') {
                throw new \DomainException('يجب تعيين نوع الضريبة ونوعها الفرعي المعتمدين في ETA لكل صنف.');
            }
            $canonicalTaxSubtype = EtaTaxTypeRegistry::canonicalSubtype($taxType, $taxSubtype);
            if ($canonicalTaxSubtype === null) {
                throw new \DomainException('نوع الضريبة أو النوع الفرعي للصنف غير مطابق لجداول ETA الرسمية.');
            }
            $taxSubtype = $canonicalTaxSubtype;
            if ($taxType !== 'T1') {
                throw new \DomainException('نوع الضريبة ' . $taxType . ' غير مدعوم في إصدار التكامل الحالي؛ أوقفنا الإرسال لتجنب احتساب ضريبي غير صحيح.');
            }
            if ($taxType === 'T1') {
                $taxAmount = round($netTotal * $itemTaxRate / 100, 5);
                $lineTaxes += $taxAmount;
                $taxableItems[] = [
                    'taxType' => $taxType,
                    'amount' => $this->decimal($taxAmount),
                    'subType' => $taxSubtype,
                    'rate' => $this->decimal($itemTaxRate),
                ];

                $current = (float) ($taxTotals[$taxType] ?? 0);
                $taxTotals[$taxType] = round($current + $taxAmount, 5);
            }

            $lineTotal = round($netTotal + $lineTaxes, 5);
            $currency = strtoupper(trim((string) ($sale['transaction_currency_code'] ?? 'EGP'))) ?: 'EGP';
            if ($currency !== 'EGP') {
                throw new \DomainException('إرسال الفواتير بعملة غير الجنيه المصري غير مدعوم حتى اكتمال تحويل العملة حسب مواصفات ETA.');
            }

            $invoiceLines[] = [
                'description' => (string) $item['product_name'],
                'itemType' => $itemType,
                'itemCode' => $itemCode,
                'unitType' => $unitType,
                'quantity' => $this->decimal($quantity),
                'unitValue' => [
                    'currencySold' => $currency,
                    'amountEGP' => $this->decimal($effectiveUnitPrice),
                ],
                'salesTotal' => $this->decimal($salesTotal),
                'total' => $this->decimal($lineTotal),
                'valueDifference' => 0,
                'totalTaxableFees' => 0,
                'netTotal' => $this->decimal($netTotal),
                'itemsDiscount' => $this->decimal($itemsDiscount),
                'discount' => [
                    'amount' => $this->decimal($itemsDiscount),
                ],
                'taxableItems' => $taxableItems,
                'internalCode' => (string) $item['product_id'],
            ];

            $totalSalesAmount += $salesTotal;
            $totalItemsDiscountAmount += $itemsDiscount;
            $netAmount += $netTotal;
        }

        $headerDiscountGross = max(0.0, (float) ($sale['discount_value'] ?? 0));
        $extraDiscountGross = max(0.0, round($headerDiscountGross - $lineDiscountGross, 5));
        $extraDiscountAmount = max(0.0, $extraDiscountGross);
        $netAmount = round($netAmount, 5);
        $taxAmountHeader = 0.0;
        $taxTotalsOutput = [];
        foreach ($taxTotals as $taxType => $amount) {
            $taxAmountHeader += (float) $amount;
            $taxTotalsOutput[] = [
                'taxType' => (string) $taxType,
                'amount' => $this->decimal((float) $amount),
            ];
        }
        $totalAmount = round($netAmount + $taxAmountHeader - $extraDiscountAmount, 5);

        $receiver = ['type' => $receiverType];
        if ($receiverId !== '') {
            $receiver['id'] = $receiverId;
        }
        if ($receiverName !== '') {
            $receiver['name'] = $receiverName;
        }
        if ($receiverAddress !== null) {
            $receiver['address'] = $receiverAddress;
        }
        $receiverMinimum = $this->config->personReceiverMinAmount();
        if (
            $receiverType === 'P'
            && ($receiverMinimum === null || $totalAmount >= $receiverMinimum)
            && ($receiverId === '' || $receiverName === '' || $receiverAddress === null)
        ) {
            throw new \DomainException(
                'بيانات مستلم الشخص الطبيعي غير مكتملة للمبلغ الحالي وفق الحد المعتمد في إعداد ETA.'
            );
        }

        $internalId = trim((string) ($sale['invoice_number'] ?: 'SALE-' . $saleId));
        $issuedAt = $this->issuedAt($sale);
        $document = [
            'issuer' => [
                'type' => 'B',
                'id' => $registrationNumber,
                'name' => $companyName,
                'address' => [
                    'branchId' => $etaBranchId,
                    'country' => $issuerAddress['country'],
                    'governate' => $issuerAddress['governate'],
                    'regionCity' => $issuerAddress['regionCity'],
                    'street' => $issuerAddress['street'],
                    'buildingNumber' => $issuerAddress['buildingNumber'],
                    'postalCode' => $issuerAddress['postalCode'],
                ],
            ],
            'receiver' => $receiver,
            'documentType' => 'i',
            'documentTypeVersion' => '1.0',
            'dateTimeIssued' => $issuedAt,
            'taxpayerActivityCode' => $activityCode,
            'internalId' => $internalId,
            'invoiceLines' => $invoiceLines,
            'totalSalesAmount' => $this->decimal($totalSalesAmount),
            'totalDiscountAmount' => $this->decimal($totalItemsDiscountAmount),
            'netAmount' => $this->decimal($netAmount),
            'taxTotals' => $taxTotalsOutput,
            'extraDiscountAmount' => $this->decimal($extraDiscountAmount),
            'totalItemsDiscountAmount' => $this->decimal($totalItemsDiscountAmount),
            'totalAmount' => $this->decimal($totalAmount),
            'signatures' => [],
        ];

        return [
            'internalId' => $internalId,
            'document' => $document,
        ];
    }

    public function serializeJsonDocument(array $document): string
    {
        $result = '';
        foreach ($document as $name => $value) {
            if ((string) $name === 'signatures') {
                continue;
            }
            if (is_array($value) && array_is_list($value)) {
                $result .= '"' . strtoupper((string) $name) . '"';
                foreach ($value as $element) {
                    $result .= '"' . strtoupper((string) $name) . '"';
                    $result .= $this->serializeJsonValue($element);
                }
                continue;
            }

            $result .= '"' . strtoupper((string) $name) . '"';
            $result .= $this->serializeJsonValue($value);
        }
        return $result;
    }

    private function serializeJsonValue(mixed $value): string
    {
        if (is_array($value)) {
            $result = '';
            foreach ($value as $name => $element) {
                if (is_int($name)) {
                    $result .= $this->serializeJsonValue($element);
                    continue;
                }
                if (is_array($element) && array_is_list($element)) {
                    $result .= '"' . strtoupper((string) $name) . '"';
                    foreach ($element as $arrayElement) {
                        $result .= '"' . strtoupper((string) $name) . '"';
                        $result .= $this->serializeJsonValue($arrayElement);
                    }
                    continue;
                }
                $result .= '"' . strtoupper((string) $name) . '"';
                $result .= $this->serializeJsonValue($element);
            }
            return $result;
        }

        if ($value === null) {
            throw new \UnexpectedValueException('ETA canonical serialization cannot include null values.');
        }
        if (is_string($value)) {
            $encoded = json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
            return $encoded;
        }
        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (is_float($value)) {
            $value = json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        } else {
            $value = (string) $value;
        }
        return '"' . $value . '"';
    }

    private function decimal(float $value): float
    {
        return round($value, 5);
    }

    private function issuedAt(array $sale): string
    {
        $issuedAt = trim((string) (
            $sale['approved_at'] ?? $sale['created_at'] ?? $sale['sale_date'] ?? ''
        ));
        if ($issuedAt === '') {
            throw new \DomainException('تاريخ إصدار الفاتورة غير متاح لإعداد مستند ETA.');
        }

        try {
            $date = new \DateTimeImmutable($issuedAt);
        } catch (\Throwable $e) {
            throw new \DomainException('تاريخ إصدار الفاتورة غير صالح لإعداد مستند ETA.');
        }

        $utc = $date->setTimezone(new \DateTimeZone('UTC'));
        if ($utc > new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
            throw new \DomainException('لا يمكن إرسال مستند ETA بتاريخ إصدار مستقبلي.');
        }

        return $utc->format('Y-m-d\TH:i:s\Z');
    }
}
