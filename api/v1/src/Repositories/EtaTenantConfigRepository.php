<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\Eta\EtaCredentialCipher;
use PDO;

final class EtaTenantConfigRepository
{
    private PDO $db;
    private ?EtaCredentialCipher $credentialCipher;

    public function __construct(PDO $db, ?EtaCredentialCipher $cipher = null)
    {
        $this->db = $db;
        $this->credentialCipher = $cipher;
    }

    public function find(int $tenantId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM eta_tenant_config WHERE tenant_id = ? LIMIT 1');
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $cipher = $this->cipher();
        $row['client_secret'] = $cipher->decrypt(
            $tenantId,
            'client_secret',
            (string) $row['client_secret_encrypted']
        );
        $row['certificate_p12'] = $cipher->decrypt(
            $tenantId,
            'certificate_p12',
            (string) $row['certificate_p12_encrypted']
        );
        $row['certificate_password'] = $cipher->decrypt(
            $tenantId,
            'certificate_password',
            (string) $row['certificate_password_encrypted']
        );

        return $row;
    }

    public function save(int $tenantId, int $userId, array $config): void
    {
        $cipher = $this->cipher();
        $values = [
            $tenantId,
            !empty($config['enabled']) ? 1 : 0,
            $config['environment'],
            $config['client_id'],
            $cipher->encrypt($tenantId, 'client_secret', $config['client_secret']),
            $config['registration_number'],
            $config['registration_name'],
            $config['activity_code'],
            $config['on_behalf_of'] !== '' ? $config['on_behalf_of'] : null,
            $cipher->encrypt($tenantId, 'certificate_p12', $config['certificate_p12']),
            $cipher->encrypt($tenantId, 'certificate_password', $config['certificate_password']),
            $config['address_country'],
            $config['address_governate'],
            $config['address_region_city'],
            $config['address_street'],
            $config['address_building_number'],
            $config['address_postal_code'] !== '' ? $config['address_postal_code'] : null,
            $config['person_receiver_min_amount'],
            $userId,
        ];

        $driver = (string) $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $sql = 'INSERT INTO eta_tenant_config (
                tenant_id, enabled, environment, client_id, client_secret_encrypted,
                registration_number, registration_name, activity_code, on_behalf_of, certificate_p12_encrypted,
                certificate_password_encrypted, address_country, address_governate,
                address_region_city, address_street, address_building_number,
                address_postal_code, person_receiver_min_amount, updated_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(tenant_id) DO UPDATE SET
                enabled = excluded.enabled, environment = excluded.environment,
                client_id = excluded.client_id, client_secret_encrypted = excluded.client_secret_encrypted,
                registration_number = excluded.registration_number, registration_name = excluded.registration_name,
                activity_code = excluded.activity_code,
                on_behalf_of = excluded.on_behalf_of, certificate_p12_encrypted = excluded.certificate_p12_encrypted,
                certificate_password_encrypted = excluded.certificate_password_encrypted,
                address_country = excluded.address_country, address_governate = excluded.address_governate,
                address_region_city = excluded.address_region_city, address_street = excluded.address_street,
                address_building_number = excluded.address_building_number,
                address_postal_code = excluded.address_postal_code,
                person_receiver_min_amount = excluded.person_receiver_min_amount,
                updated_by = excluded.updated_by, updated_at = CURRENT_TIMESTAMP';
        } else {
            $sql = 'INSERT INTO eta_tenant_config (
                tenant_id, enabled, environment, client_id, client_secret_encrypted,
                registration_number, registration_name, activity_code, on_behalf_of, certificate_p12_encrypted,
                certificate_password_encrypted, address_country, address_governate,
                address_region_city, address_street, address_building_number,
                address_postal_code, person_receiver_min_amount, updated_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                enabled = VALUES(enabled), environment = VALUES(environment),
                client_id = VALUES(client_id), client_secret_encrypted = VALUES(client_secret_encrypted),
                registration_number = VALUES(registration_number), registration_name = VALUES(registration_name),
                activity_code = VALUES(activity_code),
                on_behalf_of = VALUES(on_behalf_of), certificate_p12_encrypted = VALUES(certificate_p12_encrypted),
                certificate_password_encrypted = VALUES(certificate_password_encrypted),
                address_country = VALUES(address_country), address_governate = VALUES(address_governate),
                address_region_city = VALUES(address_region_city), address_street = VALUES(address_street),
                address_building_number = VALUES(address_building_number),
                address_postal_code = VALUES(address_postal_code),
                person_receiver_min_amount = VALUES(person_receiver_min_amount),
                updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
    }

    public function publicConfig(int $tenantId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT enabled, environment, client_id, registration_number, registration_name, activity_code,
                    on_behalf_of, address_country, address_governate, address_region_city,
                    address_street, address_building_number, address_postal_code,
                    person_receiver_min_amount, updated_at
             FROM eta_tenant_config WHERE tenant_id = ? LIMIT 1'
        );
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return [
            'enabled' => (bool) $row['enabled'],
            'environment' => (string) $row['environment'],
            'client_id' => (string) $row['client_id'],
            'client_secret_configured' => true,
            'registration_number' => (string) $row['registration_number'],
            'registration_name' => (string) $row['registration_name'],
            'activity_code' => (string) $row['activity_code'],
            'on_behalf_of' => $row['on_behalf_of'],
            'certificate_configured' => true,
            'address' => [
                'country' => (string) $row['address_country'],
                'governate' => (string) $row['address_governate'],
                'region_city' => (string) $row['address_region_city'],
                'street' => (string) $row['address_street'],
                'building_number' => (string) $row['address_building_number'],
                'postal_code' => $row['address_postal_code'],
            ],
            'person_receiver_min_amount' => $row['person_receiver_min_amount'] !== null
                ? (float) $row['person_receiver_min_amount']
                : null,
            'updated_at' => $row['updated_at'],
        ];
    }

    private function cipher(): EtaCredentialCipher
    {
        if ($this->credentialCipher === null) {
            $this->credentialCipher = new EtaCredentialCipher();
        }
        return $this->credentialCipher;
    }
}
