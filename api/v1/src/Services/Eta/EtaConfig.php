<?php

declare(strict_types=1);

namespace App\Services\Eta;

use App\Repositories\EtaTenantConfigRepository;
use PDO;

final class EtaConfig
{
    private ?int $tenantId;
    private ?array $tenantConfig;

    public function __construct(?PDO $db = null, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->tenantConfig = null;
        if ($db !== null && $tenantId !== null) {
            $this->tenantConfig = (new EtaTenantConfigRepository($db))->find($tenantId);
        }
    }

    public function enabled(): bool
    {
        if (!filter_var($this->env('ETA_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }
        if ($this->tenantId !== null) {
            return (bool) ($this->tenantConfig['enabled'] ?? false);
        }
        return false;
    }

    public function environment(): string
    {
        $environment = strtolower(trim((string) (
            $this->tenantConfig['environment'] ?? $this->env('ETA_ENVIRONMENT', 'preproduction')
        )));
        return in_array($environment, ['preproduction', 'production'], true)
            ? $environment
            : 'preproduction';
    }

    public function identityBaseUrl(): string
    {
        $configured = trim($this->env('ETA_IDENTITY_BASE_URL', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        return $this->environment() === 'production'
            ? 'https://id.eta.gov.eg'
            : 'https://id.preprod.eta.gov.eg';
    }

    public function apiBaseUrl(): string
    {
        $configured = trim($this->env('ETA_API_BASE_URL', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        return $this->environment() === 'production'
            ? 'https://api.invoicing.eta.gov.eg'
            : 'https://api.preprod.invoicing.eta.gov.eg';
    }

    public function clientId(): string
    {
        return trim((string) ($this->tenantConfig['client_id'] ?? ''));
    }

    public function clientSecret(): string
    {
        return (string) ($this->tenantConfig['client_secret'] ?? '');
    }

    public function registrationNumber(): string
    {
        return trim((string) ($this->tenantConfig['registration_number'] ?? ''));
    }

    public function registrationName(): string
    {
        return trim((string) ($this->tenantConfig['registration_name'] ?? ''));
    }

    public function activityCode(): string
    {
        return trim((string) ($this->tenantConfig['activity_code'] ?? ''));
    }

    public function onBehalfOf(): ?string
    {
        $value = trim((string) ($this->tenantConfig['on_behalf_of'] ?? ''));
        return $value === '' ? null : $value;
    }

    public function certificateP12(): string
    {
        return (string) ($this->tenantConfig['certificate_p12'] ?? '');
    }

    public function certificatePath(): string
    {
        return '';
    }

    public function privateKeyPath(): string
    {
        return '';
    }

    public function certificatePassword(): string
    {
        return (string) ($this->tenantConfig['certificate_password'] ?? '');
    }

    public function personReceiverMinAmount(): ?float
    {
        $value = $this->tenantConfig['person_receiver_min_amount'] ?? null;
        return $value === null || $value === '' ? null : (float) $value;
    }

    public function timeoutSeconds(): int
    {
        return max(5, (int) $this->env('ETA_REQUEST_TIMEOUT_SECONDS', '30'));
    }

    public function companyAddress(): array
    {
        if ($this->tenantConfig !== null) {
            return [
                'country' => trim((string) ($this->tenantConfig['address_country'] ?? 'EG')) ?: 'EG',
                'governate' => trim((string) ($this->tenantConfig['address_governate'] ?? '')),
                'regionCity' => trim((string) ($this->tenantConfig['address_region_city'] ?? '')),
                'street' => trim((string) ($this->tenantConfig['address_street'] ?? '')),
                'buildingNumber' => trim((string) ($this->tenantConfig['address_building_number'] ?? '')),
                'postalCode' => trim((string) ($this->tenantConfig['address_postal_code'] ?? '')),
            ];
        }

        return [
            'country' => 'EG',
            'governate' => '',
            'regionCity' => '',
            'street' => '',
            'buildingNumber' => '',
            'postalCode' => '',
        ];
    }

    private function env(string $key, string $default): string
    {
        $value = $_ENV[$key] ?? getenv($key);
        return $value === false || $value === null ? $default : (string) $value;
    }
}
