<?php

declare(strict_types=1);

namespace App\Services\Eta;

final class EtaCredentialCipher
{
    private string $key;

    public function __construct(?string $encodedKey = null)
    {
        $encodedKey = $encodedKey ?? (string) ($_ENV['ETA_CONFIG_ENCRYPTION_KEY'] ?? getenv('ETA_CONFIG_ENCRYPTION_KEY'));
        $key = base64_decode($encodedKey, true);
        if ($key === false || strlen($key) !== 32) {
            throw new \RuntimeException(
                'ETA_CONFIG_ENCRYPTION_KEY must be a base64-encoded 32-byte key.'
            );
        }
        $this->key = $key;
    }

    public function encrypt(int $tenantId, string $field, string $plaintext): string
    {
        if ($tenantId <= 0 || $field === '') {
            throw new \InvalidArgumentException('ETA credential context is required.');
        }

        $nonce = random_bytes(12);
        $context = $this->context($tenantId, $field);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $context,
            16
        );
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new \RuntimeException('Unable to encrypt ETA credential.');
        }

        return 'v2:' . base64_encode($nonce . $tag . $ciphertext);
    }

    public function decrypt(int $tenantId, string $field, string $encrypted): string
    {
        if (strpos($encrypted, 'v2:') !== 0) {
            throw new \RuntimeException('Stored ETA credential has an unsupported encryption format.');
        }

        $payload = base64_decode(substr($encrypted, 3), true);
        if (
            $payload === false
            || strlen($payload) <= 28
        ) {
            throw new \RuntimeException('Stored ETA credential is malformed.');
        }

        $nonce = substr($payload, 0, 12);
        $tag = substr($payload, 12, 16);
        $ciphertext = substr($payload, 28);
        $context = $this->context($tenantId, $field);
        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $context
        );
        if ($plaintext === false) {
            throw new \RuntimeException('Unable to decrypt ETA credential; verify the encryption key.');
        }

        return $plaintext;
    }

    private function context(int $tenantId, string $field): string
    {
        return 'tenant:' . $tenantId . ':eta:' . $field . ':';
    }
}
