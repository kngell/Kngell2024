<?php

declare(strict_types=1);

final class SaveController extends AbstractBaseSaveController
{
    use ResolvesEntityContextTrait;
    use HandlesControllerErrorsTrait;
    use ResolveVariantTrait;

    public function __construct(
        private readonly EntityServiceFactory $entityFactory,
        private readonly EntityMetaRegistry $metaRegistry,
        private readonly EntityRoutes $routes,
        SaveWorkflowService $saveWorkflow,
        FormCreatorService $frm,
    ) {
        parent::__construct(null, $saveWorkflow, $frm);
    }

    #[Override]
    public function index(?string $type = null, array $data = []): Response
    {
        try {
            $this->autoDetectAndSetEntity();
            $this->ensureServiceResolved($type);
            return parent::index($type, $data);
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'save',
                rewritePhrases: ['No save_service', 'No CRUD config'],
                redirectFallback: '/admin/dashboard',
            );
        }
    }

    protected function getEntitySpecificPageTitle(): string
    {
        $this->ensureConfigLoaded();
        return $this->currentMeta->displayName . ' Section';
    }

    protected function onEntityResolved(): void
    {
        $this->saveService = null;
        $this->variant = null;
    }

    // protected function resolveRedirectUrlSafe(?string $fallback = null): string
    // {
    //     try {
    //         if ($this->currentEntityKey !== null) {
    //             return $this->routes->listUrl(
    //                 $this->currentEntityKey,
    //                 $this->variant,
    //             );
    //         }
    //     } catch (Throwable) {
    //     }

    //     try {
    //         $history = $this->getNavigationHistory()->getRedirectUrl();
    //         if (!empty($history)) {
    //             return $history;
    //         }
    //     } catch (Throwable) {
    //     }

    //     return $fallback ?? DeletionFlowConfig::DEFAULT_REDIRECT->value;
    // }

    private function ensureServiceResolved(?string $type = null): void
    {
        $this->ensureConfigLoaded();

        if ($this->saveService !== null) {
            return;
        }

        $this->resolveVariantFromParam($type);
        $this->saveService = $this->entityFactory->createSaveService(
            $this->currentEntityKey,
            $this->variant,
        );
    }
}