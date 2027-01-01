<?php

declare(strict_types=1);

namespace App\Handlers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\Eta\EtaIntegrationService;
use App\Services\Eta\EtaConfig;
use App\Services\Eta\EtaTenantConfigService;
use App\Services\MonologHandler;

final class EtaHandler extends BaseHandler
{
    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->logger = MonologHandler::getInstance('eta');
    }

    public function submit(Request $request, Response $response, array $args = []): Response
    {
        try {
            $tenantId = $this->extractTenantId($request);
            $saleId = (int) ($args['id'] ?? 0);
            if (!$tenantId || $saleId <= 0) {
                return $this->errorResponse($response, 'بيانات الطلب غير صالحة.', 400);
            }
            $config = new EtaConfig($this->db, (int) $tenantId);
            $result = (new EtaIntegrationService($this->db, $config))->submitSale((int) $tenantId, $saleId);
            $etaStatus = (string) ($result['eta_status'] ?? '');
            if (in_array($etaStatus, ['submission_failed', 'duplicate_submission', 'signature_failed', 'validation_failed', 'invalid'], true)) {
                return $this->errorResponse($response, 'فشل تقديم مستند ETA.', 422);
            }
            if (in_array($etaStatus, ['submitted', 'submission_incomplete', 'submission_unknown'], true)) {
                return $this->successResponse($response, $result, 202);
            }
            return $this->successResponse($response, $result, 200);
        } catch (\DomainException $e) {
            return $this->errorResponse($response, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->logger->error('ETA submission endpoint failed', [
                'message' => $e->getMessage(),
            ]);
            return $this->errorResponse($response, 'تعذر بدء إرسال مستند ETA.', 400);
        }
    }

    public function status(Request $request, Response $response, array $args = []): Response
    {
        try {
            $tenantId = $this->extractTenantId($request);
            $saleId = (int) ($args['id'] ?? 0);
            if (!$tenantId || $saleId <= 0) {
                return $this->errorResponse($response, 'بيانات الطلب غير صالحة.', 400);
            }
            $result = (new EtaIntegrationService($this->db))->statusForSale((int) $tenantId, $saleId);
            return $this->successResponse($response, $result, 200);
        } catch (\DomainException $e) {
            return $this->errorResponse($response, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->logger->error('ETA status endpoint failed', [
                'message' => $e->getMessage(),
            ]);
            return $this->errorResponse($response, 'تعذر قراءة حالة مستند ETA.', 400);
        }
    }

    public function poll(Request $request, Response $response, array $args = []): Response
    {
        try {
            $tenantId = $this->extractTenantId($request);
            $saleId = (int) ($args['id'] ?? 0);
            if (!$tenantId || $saleId <= 0) {
                return $this->errorResponse($response, 'بيانات الطلب غير صالحة.', 400);
            }
            $config = new EtaConfig($this->db, (int) $tenantId);
            $result = (new EtaIntegrationService($this->db, $config))->pollSale((int) $tenantId, $saleId);
            return $this->successResponse($response, $result, 200);
        } catch (\DomainException $e) {
            return $this->errorResponse($response, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->logger->error('ETA polling endpoint failed', [
                'message' => $e->getMessage(),
            ]);
            return $this->errorResponse($response, 'تعذر متابعة مستند ETA.', 400);
        }
    }

    public function getTenantConfig(Request $request, Response $response): Response
    {
        $tenantId = $this->extractTenantId($request);
        if (!$tenantId) {
            return $this->errorResponse($response, 'مطلوب معرف المستأجر.', 403);
        }

        try {
            return $this->successResponse(
                $response,
                (new EtaTenantConfigService($this->db))->get((int) $tenantId),
                200
            );
        } catch (\Throwable $e) {
            $this->logger->error('ETA configuration read failed', [
                'tenant_id' => (int) $tenantId,
                'message' => $e->getMessage(),
            ]);
            return $this->errorResponse($response, 'تعذر قراءة إعدادات ETA.', 500);
        }
    }

    public function updateTenantConfig(Request $request, Response $response): Response
    {
        $tenantId = $this->extractTenantId($request);
        $user = $request->getAttribute('user');
        $user = is_object($user) ? (array) $user : (is_array($user) ? $user : []);
        $userId = (int) ($user['id'] ?? 0);
        $body = $request->getParsedBody();
        if (!$tenantId || $userId <= 0 || !is_array($body)) {
            return $this->errorResponse($response, 'بيانات إعداد ETA غير صالحة.', 400);
        }

        try {
            $result = (new EtaTenantConfigService($this->db))->update(
                (int) $tenantId,
                $userId,
                $body
            );
            return $this->successResponse($response, $result, 200);
        } catch (\DomainException $e) {
            return $this->errorResponse($response, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->logger->error('ETA configuration update failed', [
                'tenant_id' => (int) $tenantId,
                'user_id' => $userId,
                'message' => $e->getMessage(),
            ]);
            return $this->errorResponse($response, 'تعذر حفظ إعدادات ETA.', 500);
        }
    }
}
