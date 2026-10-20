<?php

declare(strict_types=1);

final class DataPersistenceService implements DataPersistenceServiceInterface
{
    public function __construct(
        private SaveWorflowService $saveWorkflow,
        private DeleteWorkflowService $deleteWorkflow,
        private EntityServiceFactory $entityFactory,
    ) {
    }

    public function save(Request $request, array $data, string $entityKey): SaveResult
    {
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

    public function getModel(string $entityKey = 'orders'): Model
    {
        $saveService = $this->entityFactory->createSaveService($entityKey);
        return $saveService->getModel();
    }
}