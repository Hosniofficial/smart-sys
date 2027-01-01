<?php

declare(strict_types=1);

namespace App\Services\Eta;

use PDO;
use App\Services\MonologHandler;

final class EtaIntegrationService
{
    private PDO $db;
    private EtaConfig $config;
    private EtaOAuthClient $oauth;
    private EtaHttpClient $http;
    private EtaDocumentBuilder $builder;
    private EtaSignatureService $signer;
    private $logger;

    public function __construct(
        PDO $db,
        ?EtaConfig $config = null,
        ?EtaOAuthClient $oauth = null,
        ?EtaHttpClient $http = null
    ) {
        $this->db = $db;
        $this->config = $config ?? new EtaConfig();
        $this->http = $http ?? new EtaHttpClient($this->config);
        $this->oauth = $oauth ?? new EtaOAuthClient($this->config, $this->http);
        $this->builder = new EtaDocumentBuilder($db, $this->config);
        $this->signer = new EtaSignatureService($this->config, $this->builder);
        $this->logger = MonologHandler::getInstance('eta');
    }

    public function submitSale(int $tenantId, int $saleId): array
    {
        if (!$this->config->enabled()) {
            throw new \DomainException('تكامل ETA غير مفعل حاليًا.');
        }

        $saleStmt = $this->db->prepare(
            'SELECT id, status, invoice_number, eta_status FROM sales
             WHERE id = ? AND tenant_id = ?
             LIMIT 1'
        );
        $saleStmt->execute([$saleId, $tenantId]);
        $sale = $saleStmt->fetch(PDO::FETCH_ASSOC);
        if (!$sale) {
            throw new \DomainException('الفاتورة غير موجودة لهذا المستأجر.');
        }
        if (!in_array(strtolower(trim((string) $sale['status'])), ['paid', 'pending_payment', 'partial'], true)) {
            throw new \DomainException('لا يمكن إرسال الفاتورة إلى ETA إلا بعد اعتمادها وإصدارها نهائيًا.');
        }

        $documentStmt = $this->db->prepare(
            'SELECT * FROM eta_documents
             WHERE tenant_id = ? AND source_type = ? AND source_id = ?
             LIMIT 1'
        );
        $documentStmt->execute([$tenantId, 'sale', $saleId]);
        $existing = $documentStmt->fetch(PDO::FETCH_ASSOC);
        if ($existing && in_array((string) $existing['status'], [
            'submitting',
            'submitted',
            'submission_incomplete',
            'submission_unknown',
            'valid',
        ], true)) {
            if ((string) $existing['status'] === 'submitting') {
                throw new \DomainException('إرسال ETA قيد التنفيذ حاليًا؛ انتظر النتيجة أو استعلم عن حالة المستند.');
            }
            return $this->statusForSale($tenantId, $saleId);
        }
        if ($existing && in_array((string) $existing['status'], ['invalid', 'rejected', 'cancelled'], true)) {
            throw new \DomainException('الفاتورة مرفوضة من ETA ولا يتم إعادة إرسالها تلقائيًا. أصلح البيانات ثم أنشئ تصحيحًا أو مستندًا جديدًا وفق قواعد المرجع.');
        }

        $built = $this->builder->buildInvoice($tenantId, $saleId);
        try {
            $document = $this->signer->sign($built['document']);
        } catch (\Throwable $e) {
            $this->logger->error('ETA signing failed; document was not submitted', [
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'exception' => get_class($e),
            ]);
            throw $e;
        }
        $internalId = (string) $built['internalId'];
        $idempotencyKey = hash('sha256', $tenantId . '|sale|' . $saleId . '|' . $internalId);

        $payloadJson = json_encode(
            ['documents' => [$document]],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );
        $signedPayloadJson = json_encode(
            $document,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );
        if ($payloadJson === false || $signedPayloadJson === false) {
            throw new \RuntimeException('تعذر ترميز مستند ETA إلى JSON.');
        }

        $documentId = $existing ? (int) $existing['id'] : 0;
        $this->db->beginTransaction();
        try {
            if ($existing) {
                $update = $this->db->prepare(
                    'UPDATE eta_documents
                     SET status = ?, payload_json = ?, signed_payload_json = ?,
                         error_json = NULL, updated_at = CURRENT_TIMESTAMP
                     WHERE id = ? AND tenant_id = ?
                       AND status IN (\'submission_failed\', \'duplicate_submission\', \'validation_failed\', \'signature_failed\')'
                );
                $update->execute([
                    'submitting',
                    $payloadJson,
                    $signedPayloadJson,
                    (int) $existing['id'],
                    $tenantId,
                ]);
                if ($update->rowCount() !== 1) {
                    throw new \DomainException('حالة مستند ETA تغيرت أثناء الإرسال؛ أعد الاستعلام عن الحالة.');
                }
            } else {
                $insert = $this->db->prepare(
                    'INSERT INTO eta_documents (
                        tenant_id, source_type, source_id, document_type, document_version,
                        internal_id, idempotency_key, status, payload_json, signed_payload_json
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $tenantId,
                    'sale',
                    $saleId,
                    'i',
                    '1.0',
                    $internalId,
                    $idempotencyKey,
                    'submitting',
                    $payloadJson,
                    $signedPayloadJson,
                ]);
                $documentId = (int) $this->db->lastInsertId();
            }
            $this->db->prepare(
                'UPDATE sales SET eta_status = ?, eta_last_error = NULL, eta_updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND tenant_id = ?'
            )->execute(['submitting', $saleId, $tenantId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $attemptId = $this->startAttempt(
            $tenantId,
            $documentId,
            'submit',
            hash('sha256', $payloadJson)
        );
        try {
            $accessToken = $this->oauth->accessToken();
        } catch (\Throwable $e) {
            $this->finishAttempt($tenantId, $attemptId, 'failed', null, null, $e->getMessage());
            $this->markSubmissionFailure($tenantId, $saleId, 'submission_failed', $e->getMessage());
            $this->logger->error('ETA authentication failed before document submission', [
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'exception' => get_class($e),
            ]);
            return $this->statusForSale($tenantId, $saleId);
        }
        $headers = [
            'Accept: application/json',
            'Accept-Language: ar',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ];

        try {
            $result = $this->http->request(
                'POST',
                $this->config->apiBaseUrl() . '/api/v1.0/documentsubmissions/',
                $headers,
                $payloadJson,
                true,
                1
            );
        } catch (\Throwable $e) {
            $this->finishAttempt($tenantId, $attemptId, 'unknown', null, null, $e->getMessage());
            $this->markSubmissionFailure($tenantId, $saleId, 'submission_unknown', $e->getMessage());
            $this->logger->error('ETA submission outcome is unknown; automatic retry was stopped', [
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'exception' => get_class($e),
            ]);
            return $this->statusForSale($tenantId, $saleId);
        }

        $now = date('Y-m-d H:i:s');
        $errorJson = json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($result['status'] === 202) {
            $submissionUuid = (string) ($result['body']['submissionUUID'] ?? '');
            $accepted = (array) ($result['body']['acceptedDocuments'] ?? []);
            $rejected = (array) ($result['body']['rejectedDocuments'] ?? []);
            $acceptedDocument = null;
            $rejectedDocument = null;
            foreach ($accepted as $acceptedItem) {
                if (is_array($acceptedItem)
                    && (string) ($acceptedItem['internalId'] ?? '') === $internalId
                ) {
                    $acceptedDocument = $acceptedItem;
                    break;
                }
            }
            foreach ($rejected as $rejectedItem) {
                if (is_array($rejectedItem)
                    && (string) ($rejectedItem['internalId'] ?? '') === $internalId
                ) {
                    $rejectedDocument = $rejectedItem;
                    break;
                }
            }
            if ($submissionUuid === '' || $acceptedDocument === null) {
                $status = $rejectedDocument !== null ? 'invalid' : 'submission_incomplete';
                $etaUuid = null;
                $longId = null;
            } else {
                $status = 'submitted';
                $etaUuid = (string) ($acceptedDocument['uuid'] ?? '');
                $longId = (string) ($acceptedDocument['longId'] ?? '');
            }

            $this->db->beginTransaction();
            try {
                $this->db->prepare(
                    'UPDATE eta_documents
                     SET status = ?, eta_uuid = ?, eta_long_id = ?, submission_uuid = ?,
                         submitted_at = ?, error_json = ?, updated_at = CURRENT_TIMESTAMP
                     WHERE tenant_id = ? AND source_type = ? AND source_id = ?'
                )->execute([
                    $status,
                    $etaUuid,
                    $longId,
                    $submissionUuid,
                    $now,
                    $rejectedDocument !== null
                        ? json_encode($rejectedDocument, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : null,
                    $tenantId,
                    'sale',
                    $saleId,
                ]);
                $this->db->prepare(
                    'UPDATE sales
                     SET eta_status = ?, eta_uuid = ?, eta_submission_uuid = ?, eta_updated_at = ?
                     WHERE id = ? AND tenant_id = ?'
                )->execute([
                    $status,
                    $etaUuid,
                    $submissionUuid,
                    $now,
                    $saleId,
                    $tenantId,
                ]);
                $this->db->commit();
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
            $this->finishAttempt(
                $tenantId,
                $attemptId,
                $status,
                (int) $result['status'],
                $errorJson,
                null
            );
        } else {
            $status = (int) $result['status'] >= 500
                ? 'submission_unknown'
                : $this->classifySubmissionFailure($result);
            $this->db->prepare(
                'UPDATE eta_documents
                 SET status = ?, error_json = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE tenant_id = ? AND source_type = ? AND source_id = ?'
            )->execute([
                $status,
                $errorJson,
                $tenantId,
                'sale',
                $saleId,
            ]);
            $this->finishAttempt(
                $tenantId,
                $attemptId,
                $status,
                (int) $result['status'],
                $errorJson,
                $this->safeErrorMessage($result)
            );
            $this->db->prepare(
                'UPDATE sales
                 SET eta_status = ?, eta_last_error = ?, eta_updated_at = ?
                 WHERE id = ? AND tenant_id = ?'
            )->execute([
                $status,
                $this->safeErrorMessage($result),
                $now,
                $saleId,
                $tenantId,
            ]);
        }

        $this->logger->info('ETA document submission completed', [
            'tenant_id' => $tenantId,
            'sale_id' => $saleId,
            'document_status' => $status,
            'http_status' => $result['status'],
        ]);

        return $this->statusForSale($tenantId, $saleId);
    }

    public function pollSale(int $tenantId, int $saleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM eta_documents
             WHERE tenant_id = ? AND source_type = ? AND source_id = ?
             LIMIT 1'
        );
        $stmt->execute([$tenantId, 'sale', $saleId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$document) {
            throw new \DomainException('لا يوجد مستند ETA مرتبط بهذه الفاتورة.');
        }

        $etaUuid = trim((string) ($document['eta_uuid'] ?? ''));
        $submissionUuid = trim((string) ($document['submission_uuid'] ?? ''));
        $reference = $etaUuid !== '' ? 'uuid:' . $etaUuid : 'submission:' . $submissionUuid;
        $attemptId = $this->startAttempt(
            $tenantId,
            (int) $document['id'],
            'poll',
            hash('sha256', $reference)
        );
        $httpStatus = null;
        $responseBody = null;
        $errorMessage = null;

        try {
            if ($etaUuid !== '') {
                $accessToken = $this->oauth->accessToken();
                $result = $this->http->request(
                    'GET',
                    $this->config->apiBaseUrl() . '/api/v1.0/documents/' . rawurlencode($etaUuid) . '/details',
                    [
                        'Accept: application/json',
                        'Accept-Language: ar',
                        'Authorization: Bearer ' . $accessToken,
                    ],
                    null,
                    true,
                    3
                );
                $httpStatus = (int) $result['status'];
                $responseBody = $result['body'];
                if ($httpStatus === 200) {
                    $this->applyDocumentDetails($tenantId, $saleId, $document, $result['body']);
                } else {
                    $this->recordPollError($tenantId, $saleId, $document, $result);
                    $errorMessage = $this->safeErrorMessage($result);
                }
            } elseif ($submissionUuid !== '') {
                $accessToken = $this->oauth->accessToken();
                $result = $this->http->request(
                    'GET',
                    $this->config->apiBaseUrl()
                        . '/api/v1.0/documentsubmissions/'
                        . rawurlencode($submissionUuid)
                        . '?pageNo=1&pageSize=100',
                    [
                        'Accept: application/json',
                        'Accept-Language: ar',
                        'Authorization: Bearer ' . $accessToken,
                    ],
                    null,
                    true,
                    3
                );
                $httpStatus = (int) $result['status'];
                $responseBody = $result['body'];
                if ($httpStatus === 200) {
                    $documentSummary = (array) ($result['body']['documentSummary'] ?? []);
                    foreach ($documentSummary as $summary) {
                        if (!is_array($summary)
                            || (string) ($summary['internalId'] ?? '') !== (string) $document['internal_id']
                        ) {
                            continue;
                        }

                        $summaryUuid = trim((string) ($summary['uuid'] ?? ''));
                        if ($summaryUuid === '') {
                            $errorMessage = 'ETA returned a matching submission without a document UUID.';
                            break;
                        }

                        $detailsResult = $this->http->request(
                            'GET',
                            $this->config->apiBaseUrl()
                                . '/api/v1.0/documents/'
                                . rawurlencode($summaryUuid)
                                . '/details',
                            [
                                'Accept: application/json',
                                'Accept-Language: ar',
                                'Authorization: Bearer ' . $this->oauth->accessToken(),
                            ],
                            null,
                            true,
                            3
                        );
                        $httpStatus = (int) $detailsResult['status'];
                        $responseBody = $detailsResult['body'];
                        if ($httpStatus === 200) {
                            $this->applyDocumentDetails($tenantId, $saleId, $document, $detailsResult['body']);
                        } else {
                            $this->recordPollError($tenantId, $saleId, $document, $detailsResult);
                            $errorMessage = $this->safeErrorMessage($detailsResult);
                        }
                        break;
                    }
                } else {
                    $this->recordPollError($tenantId, $saleId, $document, $result);
                    $errorMessage = $this->safeErrorMessage($result);
                }
            } else {
                $errorMessage = 'No ETA UUID or submission UUID is available for polling.';
                $this->finishAttempt(
                    $tenantId,
                    $attemptId,
                    'skipped',
                    null,
                    null,
                    $errorMessage
                );
                return $this->statusForSale($tenantId, $saleId);
            }

            $responseJson = json_encode($responseBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->finishAttempt(
                $tenantId,
                $attemptId,
                $errorMessage === null ? 'completed' : 'failed',
                $httpStatus,
                $responseJson === false ? null : $responseJson,
                $errorMessage
            );
        } catch (\Throwable $e) {
            $responseJson = json_encode($responseBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->finishAttempt(
                $tenantId,
                $attemptId,
                'failed',
                $httpStatus,
                $responseJson === false ? null : $responseJson,
                $e->getMessage()
            );
            throw $e;
        }

        return $this->statusForSale($tenantId, $saleId);
    }

    public function statusForSale(int $tenantId, int $saleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, s.invoice_number, s.status AS sale_status, s.eta_status,
                    s.eta_last_error
             FROM sales s
             LEFT JOIN eta_documents d
               ON d.tenant_id = s.tenant_id
              AND d.source_type = ?
              AND d.source_id = s.id
             WHERE s.id = ? AND s.tenant_id = ?
             LIMIT 1'
        );
        $stmt->execute(['sale', $saleId, $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \DomainException('الفاتورة غير موجودة لهذا المستأجر.');
        }

        $validation = null;
        if (!empty($row['validation_results_json'])) {
            $decoded = json_decode((string) $row['validation_results_json'], true);
            $validation = is_array($decoded) ? $decoded : null;
        }
        $error = null;
        if (!empty($row['error_json'])) {
            $decoded = json_decode((string) $row['error_json'], true);
            $error = is_array($decoded) ? $decoded : null;
        }

        return [
            'sale_id' => $saleId,
            'invoice_number' => $row['invoice_number'],
            'sale_status' => $row['sale_status'],
            'eta_status' => $row['eta_status'] ?: 'not_submitted',
            'eta_uuid' => $row['eta_uuid'] ?? null,
            'submission_uuid' => $row['submission_uuid'] ?? null,
            'long_id' => $row['eta_long_id'] ?? null,
            'validation_status' => $row['validation_status'] ?? null,
            'validation_results' => $validation,
            'error' => $error,
            'submitted_at' => $row['submitted_at'] ?? null,
            'completed_at' => $row['completed_at'] ?? null,
            'last_error' => $row['eta_last_error'] ?? null,
        ];
    }

    private function applyDocumentDetails(
        int $tenantId,
        int $saleId,
        array $document,
        array $details
    ): void {
        $status = strtolower(trim((string) ($details['status'] ?? 'submitted')));
        $validationResults = $details['validationResults'] ?? null;
        $validationJson = json_encode(
            $validationResults,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $etaStatus = in_array($status, ['valid', 'invalid', 'rejected', 'cancelled'], true)
            ? $status
            : 'submitted';
        $completedAt = in_array($etaStatus, ['valid', 'invalid', 'rejected', 'cancelled'], true)
            ? date('Y-m-d H:i:s')
            : null;

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE eta_documents
                 SET status = ?, eta_uuid = COALESCE(?, eta_uuid),
                     eta_long_id = COALESCE(?, eta_long_id),
                     submission_uuid = COALESCE(?, submission_uuid),
                     validation_status = ?, validation_results_json = ?,
                     completed_at = COALESCE(?, completed_at),
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND tenant_id = ?'
            )->execute([
                $etaStatus,
                $details['uuid'] ?? null,
                $details['longId'] ?? null,
                $details['submissionUUID'] ?? null,
                is_array($validationResults) ? ($validationResults['status'] ?? null) : null,
                $validationJson,
                $completedAt,
                (int) $document['id'],
                $tenantId,
            ]);
            $this->db->prepare(
                'UPDATE sales
                 SET eta_status = ?, eta_uuid = COALESCE(?, eta_uuid),
                     eta_submission_uuid = COALESCE(?, eta_submission_uuid),
                     eta_validation_status = ?, eta_updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND tenant_id = ?'
            )->execute([
                $etaStatus,
                $details['uuid'] ?? null,
                $details['submissionUUID'] ?? null,
                is_array($validationResults) ? ($validationResults['status'] ?? null) : null,
                $saleId,
                $tenantId,
            ]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function recordPollError(
        int $tenantId,
        int $saleId,
        array $document,
        array $result
    ): void {
        $errorJson = json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $message = $this->safeErrorMessage($result);
        $this->db->prepare(
            'UPDATE eta_documents
             SET error_json = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND tenant_id = ?'
        )->execute([$errorJson, (int) $document['id'], $tenantId]);
        $this->db->prepare(
            'UPDATE sales SET eta_last_error = ?, eta_updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND tenant_id = ?'
        )->execute([$message, $saleId, $tenantId]);
    }

    private function startAttempt(
        int $tenantId,
        int $documentId,
        string $operation,
        ?string $requestFingerprint
    ): int {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(MAX(attempt_number), 0) + 1
             FROM eta_submission_attempts
             WHERE tenant_id = ? AND eta_document_id = ?'
        );
        $stmt->execute([$tenantId, $documentId]);
        $attemptNumber = (int) $stmt->fetchColumn();
        $insert = $this->db->prepare(
            'INSERT INTO eta_submission_attempts (
                tenant_id, eta_document_id, attempt_number, operation, status, request_fingerprint
             ) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $tenantId,
            $documentId,
            $attemptNumber,
            $operation,
            'started',
            $requestFingerprint,
        ]);
        return (int) $this->db->lastInsertId();
    }

    private function finishAttempt(
        int $tenantId,
        int $attemptId,
        string $status,
        ?int $httpStatus,
        ?string $responseJson,
        ?string $errorMessage
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE eta_submission_attempts
             SET status = ?, http_status = ?, response_json = ?, error_message = ?,
                 completed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND tenant_id = ?'
        );
        $stmt->execute([
            $status,
            $httpStatus,
            $responseJson,
            $errorMessage !== null ? substr($errorMessage, 0, 2000) : null,
            $attemptId,
            $tenantId,
        ]);
    }

    private function markSubmissionFailure(
        int $tenantId,
        int $saleId,
        string $status,
        string $message
    ): void {
        $errorJson = json_encode(
            ['message' => substr($message, 0, 2000)],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE eta_documents
                 SET status = ?, error_json = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE tenant_id = ? AND source_type = ? AND source_id = ?'
            )->execute([$status, $errorJson, $tenantId, 'sale', $saleId]);
            $this->db->prepare(
                'UPDATE sales
                 SET eta_status = ?, eta_last_error = ?, eta_updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND tenant_id = ?'
            )->execute([$status, substr($message, 0, 2000), $saleId, $tenantId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function safeErrorMessage(array $result): string
    {
        $body = $result['body'] ?? [];
        $error = is_array($body['error'] ?? null) ? $body['error'] : null;
        $message = $error['message'] ?? null;
        return is_string($message) && $message !== ''
            ? $message
            : 'فشل الطلب إلى ETA برمز HTTP ' . (int) $result['status'];
    }

    private function classifySubmissionFailure(array $result): string
    {
        if ((int) $result['status'] !== 422) {
            return 'submission_failed';
        }

        $serialized = strtolower(json_encode(
            $result['body'] ?? [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));
        if (str_contains($serialized, 'duplicatesubmission')
            || str_contains($serialized, 'duplicate submission')) {
            return 'duplicate_submission';
        }
        if (str_contains($serialized, 'signature')
            || str_contains($serialized, 'certificate')
            || str_contains($serialized, 'cms')
            || str_contains($serialized, 'cades')) {
            return 'signature_failed';
        }
        if (str_contains($serialized, 'badstructure')
            || str_contains($serialized, 'badargument')
            || str_contains($serialized, 'invalid')
            || str_contains($serialized, 'validation')) {
            return 'validation_failed';
        }
        return 'submission_failed';
    }
}
