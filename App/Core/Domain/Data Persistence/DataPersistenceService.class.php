<?php

declare(strict_types=1);

final class DataPersistenceService implements DataPersistenceServiceInterface
{
    public function __construct(
        private SaveWorkflowService $saveWorkflow,
        private DeleteWorkflowService $deleteWorkflow,
        private EntityServiceFactory $entityFactory,
    ) {
    }

    public function save(Request $request, array $data, string|EntityKey $entityKey): SaveResult
    {
        $entityKey = $this->entityKey($entityKey);
        $saveService = $this->entityFactory->createSaveService($entityKey);
        return $this->saveWorkflow->handle(
            request: $request,
            saveService: $saveService,
            data: $data,
        );
    }

    public function delete(int $orderId, string $deleteOption = 'soft', string $entityKey = 'orders'): DeleteResult
    {
        $deleteService = $this->entityFactory->createDeleteService($entityKey);
        return $this->deleteWorkflow->handle(
            deleteService: $deleteService,
            id: ['key' => 'id', 'value' => $orderId],
            deleteOption: $deleteOption,
            blockType: null,
        );
    }

    public function getModel(string|EntityKey $entityKey = 'orders'): Model
    {
        $entityKey = $this->entityKey($entityKey);
        $saveService = $this->entityFactory->createSaveService($entityKey);
        return $saveService->getModel();
    }

    private function entityKey(string|EntityKey $entityKey): EntityKey
    {
        if (is_string($entityKey)) {
            $entityKey = StringUtils::camelCaseToSnakeCase($entityKey);
            $entityKey = EntityKey::tryFrom($entityKey);
            if ($entityKey === null) {
                throw new InvalidArgumentException("Invalid entity key: $entityKey");
            }
        }
        return $entityKey;
    }
}