<?php

declare(strict_types=1);

final class FormValidationApiController extends Controller implements JavascriptApiInterface
{
    public function __construct(
        private readonly ValidationRulesExporter $exporter,
    ) {
    }

    public function getSettings(): JsonResponse
    {
        $rulesFile = $this->request->getQuery()->get('rules') ?? 'productRules';

        // Security: only allow safe identifier characters.
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $rulesFile)) {
            return new JsonResponse(
                ['error' => 'Invalid rules file name'],
                HttpStatusCode::HTTP_BAD_REQUEST,
            );
        }

        try {
            $data = $this->exporter->exportForClient($rulesFile);
            return new JsonResponse($data, HttpStatusCode::HTTP_OK);
        } catch (ValidationException $e) {
            // Covers rulesFileNotFound, rulesFileAmbiguous, invalidRulesFormat.
            return new JsonResponse(
                ['error' => 'Validation rules not found'],
                HttpStatusCode::HTTP_NOT_FOUND,
            );
        } catch (Exception $e) {
            return new JsonResponse(
                ['error' => 'Failed to load validation rules: ' . $e->getMessage()],
                HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR,
            );
        }
    }

    public function getGlobalSettings(): JsonResponse
    {
        try {
            $settings = $this->exporter->getGlobalSettings();
            return new JsonResponse($settings, HttpStatusCode::HTTP_OK);
        } catch (Exception $e) {
            return new JsonResponse(
                ['error' => 'Failed to load global settings: ' . $e->getMessage()],
                HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR,
            );
        }
    }

    public function clearCache(): JsonResponse
    {
        if (!$this->request->isFromWebpackDevServer() && Environment::isProduction()) {
            return new JsonResponse(
                ['error' => 'Cache clearing not allowed in production'],
                HttpStatusCode::HTTP_FORBIDDEN,
            );
        }

        $rulesFile = $this->request->getQuery()->get('rules');

        try {
            if ($rulesFile) {
                $result = $this->exporter->clearRulesCache($rulesFile);
                $message = "Cache cleared for {$rulesFile}";
            } else {
                $result = $this->exporter->clearAllCache();
                $message = 'All validation caches cleared';
            }

            return new JsonResponse([
                'success' => $result,
                'message' => $message,
                'environment' => Environment::get('APP_ENV'),
            ], HttpStatusCode::HTTP_OK);
        } catch (Exception $e) {
            return new JsonResponse(
                ['error' => 'Failed to clear cache: ' . $e->getMessage()],
                HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR,
            );
        }
    }
}