<?php

declare(strict_types=1);

final class OrderPersistenceService
{
    public function __construct(
        private SaveWorflowService $saveWorkflow,
        private OrdersSaveService $ordersSaveService,
        private DeleteWorkflowService $deleteWorkflow,
        private OrdersDeleteService $ordersDeleteService,
        private OrdersDeleteValidator $deleteValidator,
    ) {
    }

    public function save(Request $request, array $data): SaveResult
    {
        return $this->saveWorkflow->handle(
            request: $request,
            saveService: $this->ordersSaveService,
            data: $data,
        );
    }

    public function delete(int $orderId, string $deleteOption = 'soft'): DeleteResult
    {
        $validationResult = $this->deleteValidator->validate([
            'key' => 'id',
            'value' => $orderId,
        ]);

        if (!$validationResult->isValid()) {
            return DeleteResult::failure(
                errorMessage: 'Cannot delete order',
                errorDetails: [
                    'errors' => $validationResult->getErrors(),
                    'warnings' => $validationResult->getWarnings(),
                ],
            );
        }

        return $this->deleteWorkflow->handle(
            deleteService: $this->ordersDeleteService,
            id: ['key' => 'id', 'value' => $orderId],
            deleteOption: $deleteOption,
            blockType: null,
        );
    }

    public function getModel(): OrdersModel
    {
        return $this->ordersSaveService->getModel();
    }
}