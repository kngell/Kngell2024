<?php

declare(strict_types=1);

final class InventoryPersistenceService
{
    public function __construct(
        private StockLevelModel $stockLevelModel,
        private InventoryReservationModel $reservationModel,
        private StockMovementModel $movementModel,
        private SaveWorflowService $saveWorkflow,
        private StockLevelSaveService $stockLevelSaveService,
        private InventoryReservationSaveService $reservationSaveService,
        private StockMovementSaveService $movementSaveService,
    ) {
    }

    public function saveStockLevel(array $data): SaveResult
    {
        return $this->saveWorkflow->handle(
            request: $this->createRequest($data),
            saveService: $this->stockLevelSaveService,
            data: $data,
        );
    }

    public function saveReservation(array $data): SaveResult
    {
        return $this->saveWorkflow->handle(
            request: $this->createRequest($data),
            saveService: $this->reservationSaveService,
            data: $data,
        );
    }

    public function logMovement(array $data): SaveResult
    {
        return $this->saveWorkflow->handle(
            request: $this->createRequest($data),
            saveService: $this->movementSaveService,
            data: $data,
        );
    }

    public function findReservation(string $reservationId): ?InventoryReservation
    {
        $result = $this->reservationModel->one(['id' => $reservationId]);
        if (!$result->exists()) {
            return null;
        }
        return InventoryReservation::fromArray($result->asArray());
    }

    public function findExpiredReservations(): array
    {
        $result = $this->reservationModel->all([
            'status' => 'pending',
            'expires_at' => ['<=', date('Y-m-d H:i:s')],
        ]);

        if (!$result->exists()) {
            return [];
        }

        return array_map(
            fn ($data) => InventoryReservation::fromArray($data),
            $result->asArray(),
        );
    }

    private function createRequest(array $data): Request
    {
        $request = new Request();
        $request->post->set($data);
        return $request;
    }
}