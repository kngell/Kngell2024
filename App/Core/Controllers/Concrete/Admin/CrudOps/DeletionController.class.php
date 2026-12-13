<?php

declare(strict_types=1);

final class DeletionController extends AbstractDeleteController
{
    use ResolvesEntityContextTrait;
    use HandlesControllerErrorsTrait;
    use ResolveVariantTrait;

    private ?DeleteServiceInterface $currentService = null;

    public function __construct(
        private readonly EntityServiceFactory $entityFactory,
        private readonly EntityMetaRegistry $metaRegistry,
        private readonly EntityRoutes $routes,
        private readonly DeleteWorkflowService $deleteWorkflowService,
    ) {
        parent::__construct($deleteWorkflowService);
    }

    #[Override]
    public function delete(): Response
    {
        try {
            $this->autoDetectAndSetEntity();
            $this->ensureServiceResolved();

            if ($this->deleteService === null) {
                $this->deleteService = $this->currentService;
            }

            return parent::delete();
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'deletion',
                rewritePhrases: ['No delete_service'],
            );
        }
    }

    #[Override]
    protected function getLabel(): string
    {
        $this->ensureConfigLoaded();
        return $this->currentMeta->displayName;
    }

    #[Override]
    protected function resolveRedirectUrl(): string
    {
        $this->ensureConfigLoaded();
        return $this->resolveRedirectUrlSafe();
    }

    protected function onEntityResolved(): void
    {
        $this->currentService = null;
    }

    private function ensureServiceResolved(): void
    {
        $this->ensureConfigLoaded();

        if ($this->currentService !== null) {
            return;
        }

        $this->currentService = $this->entityFactory->createDeleteService(
            $this->currentEntityKey->value,
        );
    }
}