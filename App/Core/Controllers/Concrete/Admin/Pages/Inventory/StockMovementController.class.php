<?php

declare(strict_types=1);

final class StockMovementController extends Controller
{
    public function add(): Response
    {
        $data = $this->request->getPost()->getAll();

        $errors = $this->validate($data);
        if (!empty($errors)) {
            return $this->jsonResponse(
                ['ok' => false, 'errors' => $errors],
                HttpStatusCode::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $movement = $this->extractMovement($data);

        // ── 2a: echo back, no DB write ──
        return $this->respondSuccess(
            isAjax: $this->request->isAjax(),
            message: 'test controller',
            redirect: $this->getRedirectUrl(),
            messageType: MessageType::SUCCESS,
            extraData:            [
                'ok' => true,
                'stage' => 'validate',
                'event_id' => (int) ($data['id'] ?? 0),
                'movement' => $movement,
            ],
        );
    }

    /**
     * @return array<string,string> fieldName => message
     */
    private function validate(array $data): array
    {
        $errors = [];
        $row = $data['movements'][0] ?? [];

        $productId = (int) ($row['product_id'] ?? 0);
        $quantity = (int) ($row['quantity'] ?? 0);
        $condition = (string) ($row['item_condition'] ?? '');

        if ($productId <= 0) {
            $errors['movements[0][product_id]'] = 'Please select a product.';
        }
        if ($quantity <= 0) {
            $errors['movements[0][quantity]'] = 'Quantity must be at least 1.';
        }
        if ($condition === '') {
            $errors['movements[0][item_condition]'] = 'Please select a condition.';
        }

        return $errors;
    }

    /**
     * @return array{product_id:int,variant_id:?int,quantity:int,item_condition:string}
     */
    private function extractMovement(array $data): array
    {
        $row = $data['movements'][0] ?? [];

        return [
            'product_id' => (int) ($row['product_id'] ?? 0),
            'variant_id' => isset($row['variant_id']) && $row['variant_id'] !== ''
                ? (int) $row['variant_id']
                : null,
            'quantity' => (int) ($row['quantity'] ?? 0),
            'item_condition' => (string) ($row['item_condition'] ?? ''),
        ];
    }
}
