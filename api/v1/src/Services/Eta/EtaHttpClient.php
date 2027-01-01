<?php

declare(strict_types=1);

namespace App\Services\Eta;

final class EtaHttpClient
{
    private EtaConfig $config;

    public function __construct(EtaConfig $config)
    {
        $this->config = $config;
    }

    public function request(
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        bool $json = true,
        int $maxAttempts = 3
    ): array {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('امتداد cURL غير متاح في بيئة التشغيل.');
        }

        $lastError = null;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $curl = curl_init($url);
            if ($curl === false) {
                throw new \RuntimeException('تعذر تهيئة اتصال ETA.');
            }

            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => strtoupper($method),
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => $this->config->timeoutSeconds(),
                CURLOPT_CONNECTTIMEOUT => min(10, $this->config->timeoutSeconds()),
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            if ($body !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            }

            $raw = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            $headerLines = [];
            curl_close($curl);

            if ($raw === false || $curlError !== '') {
                $lastError = $curlError !== '' ? $curlError : 'استجابة غير صالحة من ETA.';
                if ($attempt < $maxAttempts) {
                    sleep(min(2 ** ($attempt - 1), 4));
                    continue;
                }
                throw new \RuntimeException('تعذر الاتصال بمنظومة ETA: ' . $lastError);
            }

            $decoded = json_decode((string) $raw, true);
            if ($json && is_string($raw) && $raw !== '' && !is_array($decoded)) {
                $decoded = ['raw' => (string) $raw];
            }

            if ($status === 429 || $status >= 500) {
                $lastError = 'استجابة ETA مؤقتة برمز HTTP ' . $status;
                if ($attempt < $maxAttempts) {
                    sleep(min(2 ** ($attempt - 1), 4));
                    continue;
                }
            }

            return [
                'status' => $status,
                'body' => is_array($decoded) ? $decoded : [],
                'raw' => (string) $raw,
                'headers' => $headerLines,
            ];
        }

        throw new \RuntimeException($lastError ?: 'تعذر الاتصال بمنظومة ETA.');
    }
}
