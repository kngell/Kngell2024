<?php

declare(strict_types=1);

interface DataPersistenceServiceInterface
{
    public function save(Request $request, array $data, string $entityKey): SaveResult;

    public function delete(int $orderId, string $deleteOption = 'soft'): DeleteResult;

    public function getModel(): Model;
}