<?php

declare(strict_types=1);

namespace App\Services\Eta;

final class EtaSignatureService
{
    private EtaConfig $config;
    private EtaDocumentBuilder $builder;

    public function __construct(EtaConfig $config, EtaDocumentBuilder $builder)
    {
        $this->config = $config;
        $this->builder = $builder;
    }

    public function sign(array $document): array
    {
        if (
            !function_exists('openssl_cms_sign')
            || !defined('OPENSSL_CMS_CADES')
            || !defined('OPENSSL_CMS_BINARY')
            || !defined('OPENSSL_CMS_NOSMIMECAP')
            || !defined('OPENSSL_ENCODING_DER')
        ) {
            throw new \RuntimeException(
                'بيئة PHP/OpenSSL لا توفر إنشاء توقيع CAdES-BES بصيغة DER المطلوبة؛ تم إيقاف الإرسال.'
            );
        }

        $cadesFlag = constant('OPENSSL_CMS_CADES');
        $noSmimeCapabilitiesFlag = constant('OPENSSL_CMS_NOSMIMECAP');
        if (!is_int($cadesFlag) || !is_int($noSmimeCapabilitiesFlag)) {
            throw new \RuntimeException(
                'بيئة PHP/OpenSSL لا توفر أعلام توقيع CAdES-BES المطلوبة؛ تم إيقاف الإرسال.'
            );
        }

        $p12 = $this->config->certificateP12();
        $password = $this->config->certificatePassword();
        if ($p12 === '' || !openssl_pkcs12_read($p12, $certInfo, $password)) {
            throw new \RuntimeException('تعذر قراءة شهادة eSeal المخزنة لهذا المستأجر.');
        }

        $certificate = $certInfo['cert'] ?? null;
        $privateKey = $certInfo['pkey'] ?? null;
        if (
            !is_string($certificate)
            || $certificate === ''
            || (!is_string($privateKey) && !($privateKey instanceof \OpenSSLAsymmetricKey))
        ) {
            throw new \RuntimeException('تعذر تحميل شهادة eSeal والمفتاح الخاص.');
        }

        $unsigned = $this->builder->serializeJsonDocument($document);
        $hash = hash('sha256', $unsigned, true);
        $canonicalPath = tempnam(sys_get_temp_dir(), 'eta-canonical-');
        $signedPath = tempnam(sys_get_temp_dir(), 'eta-cms-');
        if ($canonicalPath === false || $signedPath === false) {
            throw new \RuntimeException('تعذر إنشاء ملفات توقيع مؤقتة.');
        }

        try {
            if (file_put_contents($canonicalPath, $hash) !== strlen($hash)) {
                throw new \RuntimeException('تعذر كتابة بيانات التوقيع المؤقتة.');
            }
            $signed = openssl_cms_sign(
                $canonicalPath,
                $signedPath,
                $certificate,
                $privateKey,
                [],
                OPENSSL_CMS_BINARY | $noSmimeCapabilitiesFlag | $cadesFlag,
                OPENSSL_ENCODING_DER
            );
            if (!$signed) {
                throw new \RuntimeException('فشل إنشاء توقيع CMS/eSeal.');
            }
            $cms = file_get_contents($signedPath);
            if ($cms === false || $cms === '') {
                throw new \RuntimeException('فشل استخراج بيانات توقيع CMS/eSeal.');
            }

            $document['signatures'] = [[
                'signatureType' => 'I',
                'value' => base64_encode($cms),
            ]];
            return $document;
        } finally {
            @unlink($canonicalPath);
            @unlink($signedPath);
        }
    }
}
