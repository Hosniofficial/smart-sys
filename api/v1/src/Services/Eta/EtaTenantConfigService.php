<?php

declare(strict_types=1);

namespace App\Services\Eta;

use App\Repositories\EtaTenantConfigRepository;
use PDO;

final class EtaTenantConfigService
{
    private EtaTenantConfigRepository $repository;

    public function __construct(PDO $db)
    {
        $this->repository = new EtaTenantConfigRepository($db);
    }

    public function get(int $tenantId): array
    {
        $platformEnabled = $_ENV['ETA_ENABLED'] ?? getenv('ETA_ENABLED');
        $encryptionKey = $_ENV['ETA_CONFIG_ENCRYPTION_KEY'] ?? getenv('ETA_CONFIG_ENCRYPTION_KEY');
        $decodedKey = is_string($encryptionKey) ? base64_decode($encryptionKey, true) : false;
        return [
            'platform_enabled' => filter_var($platformEnabled === false || $platformEnabled === null
                ? 'false'
                : $platformEnabled, FILTER_VALIDATE_BOOLEAN),
            'encryption_key_configured' => is_string($decodedKey)
                && strlen($decodedKey) === 32,
            'configuration' => $this->repository->publicConfig($tenantId),
        ];
    }

    public function update(int $tenantId, int $userId, array $input): array
    {
        if ($tenantId <= 0 || $userId <= 0) {
            throw new \InvalidArgumentException('Tenant and user are required.');
        }

        $current = $this->repository->find($tenantId);
        $environment = strtolower(trim((string) ($input['environment'] ?? '')));
        if (!in_array($environment, ['preproduction', 'production'], true)) {
            throw new \DomainException('بيئة ETA يجب أن تكون preproduction أو production.');
        }

        $enabledValue = filter_var($input['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($enabledValue === null) {
            throw new \DomainException('قيمة تفعيل ETA غير صالحة.');
        }

        $clientId = trim((string) ($input['client_id'] ?? $current['client_id'] ?? ''));
        $clientSecret = (string) ($input['client_secret'] ?? $current['client_secret'] ?? '');
        $registrationNumber = trim((string) ($input['registration_number'] ?? ''));
        $registrationName = trim((string) ($input['registration_name'] ?? ''));
        $activityCode = trim((string) ($input['activity_code'] ?? ''));
        $onBehalfOf = trim((string) ($input['on_behalf_of'] ?? ''));
        $address = is_array($input['address'] ?? null) ? $input['address'] : [];

        $country = strtoupper(trim((string) ($address['country'] ?? 'EG')));
        $governate = trim((string) ($address['governate'] ?? ''));
        $regionCity = trim((string) ($address['region_city'] ?? ''));
        $street = trim((string) ($address['street'] ?? ''));
        $buildingNumber = trim((string) ($address['building_number'] ?? ''));
        $postalCode = trim((string) ($address['postal_code'] ?? ''));

        $certificateP12 = (string) ($current['certificate_p12'] ?? '');
        if (array_key_exists('certificate_p12_base64', $input)) {
            $encodedBundle = (string) $input['certificate_p12_base64'];
            $decodedBundle = base64_decode($encodedBundle, true);
            if ($decodedBundle === false || strlen($decodedBundle) > 4 * 1024 * 1024) {
                throw new \DomainException('ملف شهادة ETA يجب أن يكون PFX/P12 صالحًا وأقل من 4 ميجابايت.');
            }
            $certificateP12 = $decodedBundle;
        }
        $certificatePassword = (string) (
            $input['certificate_password'] ?? $current['certificate_password'] ?? ''
        );

        $threshold = $input['person_receiver_min_amount'] ?? null;
        if ($threshold !== null && $threshold !== '') {
            if (!is_numeric($threshold) || (float) $threshold <= 0) {
                throw new \DomainException('حد إلزام بيانات المستلم الشخص الطبيعي يجب أن يكون مبلغًا موجبًا.');
            }
            $threshold = round((float) $threshold, 2);
        } else {
            $threshold = null;
        }

        if ($enabledValue && $threshold === null) {
            throw new \DomainException(
                'أدخل الحد الأدنى الرسمي من إعدادات ETA الذي عنده تصبح بيانات الشخص الطبيعي إلزامية.'
            );
        }

        if (
            $clientId === ''
            || $clientSecret === ''
            || $registrationNumber === ''
            || $registrationName === ''
            || $activityCode === ''
            || $certificateP12 === ''
            || $governate === ''
            || $regionCity === ''
            || $street === ''
            || $buildingNumber === ''
            || $country !== 'EG'
        ) {
            throw new \DomainException('بيانات ممول ETA والعنوان والشهادة مطلوبة قبل حفظ الإعدادات.');
        }

        if (!function_exists('openssl_pkcs12_read')
            || !openssl_pkcs12_read($certificateP12, $certificateInfo, $certificatePassword)
            || empty($certificateInfo['cert'])
            || empty($certificateInfo['pkey'])
        ) {
            throw new \DomainException('تعذر التحقق من شهادة PFX/P12 وكلمة مرورها.');
        }

        $this->repository->save($tenantId, $userId, [
            'enabled' => $enabledValue,
            'environment' => $environment,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'registration_number' => $registrationNumber,
            'registration_name' => $registrationName,
            'activity_code' => $activityCode,
            'on_behalf_of' => $onBehalfOf,
            'certificate_p12' => $certificateP12,
            'certificate_password' => $certificatePassword,
            'address_country' => $country,
            'address_governate' => $governate,
            'address_region_city' => $regionCity,
            'address_street' => $street,
            'address_building_number' => $buildingNumber,
            'address_postal_code' => $postalCode,
            'person_receiver_min_amount' => $threshold,
        ]);

        return $this->get($tenantId);
    }
}
