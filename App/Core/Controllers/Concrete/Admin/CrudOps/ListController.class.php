<?php

declare(strict_types=1);

final class ListController extends Controller
{
    use ResolvesEntityContextTrait;
    use HandlesControllerErrorsTrait;
    use ResolveVariantTrait;

    public function __construct(
        private readonly EntityServiceFactory $entityFactory,
        private readonly EntityMetaRegistry $metaRegistry,
        private readonly EntityRoutes $routes,
    ) {
        $this->layout(NavbarType::ADMIN);
    }

    public function index(?string $type = null): string|Response
    {
        try {
            $this->autoDetectAndSetEntity();
            $this->resolveVariantFromParam($type);
            $this->ensureListConfig();

            $label = $this->currentMeta->displayName;
            $this->pageTitle($label . ' List');

            $list = $this->decorate(
                ListDecorator::class,
                $this,
                [
                    'factory' => $this->resolveFactory(),
                    'adapter' => $this->resolveAdapter(),
                ],
            );

            return $this->render('/table-list', $list->page());
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'list',
                rewritePhrases: ['No list config'],
                avoidSelfRedirect: true,
            );
        }
    }

    private function ensureListConfig(): void
    {
        $this->ensureConfigLoaded();

        $crud = $this->currentMeta->crud;
        if ($crud === null
            || empty($crud->tableFactory)
            || empty($crud->modelClass)
        ) {
            throw new RuntimeException(sprintf(
                'No list config for entity "%s"',
                $this->currentMeta->entityClass,
            ));
        }
    }

    private function resolveFactory(): AbstractTableConfigFactory
    {
        return $this->entityFactory->createTableFactory(
            $this->currentEntityKey->value,
            $this->app,
        );
    }

    private function resolveAdapter(): PaginatedEntityAdapterInterface
    {
        return $this->entityFactory->createPaginatedAdapter(
            $this->currentEntityKey->value,
            $this->app,
            $this->variant,
        );
    }
}