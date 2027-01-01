<?php

declare(strict_types=1);

namespace App\Services\Eta;

final class EtaOAuthClient
{
    private EtaConfig $config;
    private EtaHttpClient $http;
    private ?array $cachedToken = null;

    public function __construct(EtaConfig $config, ?EtaHttpClient $http = null)
    {
        $this->config = $config;
        $this->http = $http ?? new EtaHttpClient($config);
    }

    public function accessToken(): string
    {
        if (
            is_array($this->cachedToken)
            && (int) ($this->cachedToken['expires_at'] ?? 0) > time() + 30
        ) {
            return (string) $this->cachedToken['access_token'];
        }

        $clientId = $this->config->clientId();
        $clientSecret = $this->config->clientSecret();
        if ($clientId === '' || $clientSecret === '') {
            throw new \RuntimeException('بيانات اعتماد ETA غير مكتملة: يلزم Client ID وClient Secret.');
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode($clientId . ':' . $clientSecret),
        ];
        $onBehalfOf = $this->config->onBehalfOf();
        if ($onBehalfOf !== null) {
            $headers[] = 'onbehalfof: ' . $onBehalfOf;
        }

        $body = http_build_query([
            'grant_type' => 'client_credentials',
            'scope' => 'InvoicingAPI',
        ], '', '&');

        $result = $this->http->request(
            'POST',
            $this->config->identityBaseUrl() . '/connect/token',
            $headers,
            $body,
            true,
            3
        );

        if ($result['status'] !== 200) {
            $error = $result['body']['error'] ?? $result['body']['error_description'] ?? 'فشل مصادقة ETA.';
            throw new \RuntimeException('فشل مصادقة ETA: ' . (is_string($error) ? $error : 'تعذر تسجيل الدخول.'));
        }

        $accessToken = (string) ($result['body']['access_token'] ?? '');
        if ($accessToken === '') {
            throw new \RuntimeException('استجابت مصادقة ETA بدون access token.');
        }
        $expiresIn = max(60, (int) ($result['body']['expires_in'] ?? 3600));
        $this->cachedToken = [
            'access_token' => $accessToken,
            'expires_at' => time() + $expiresIn,
        ];
        return $accessToken;
    }
}
