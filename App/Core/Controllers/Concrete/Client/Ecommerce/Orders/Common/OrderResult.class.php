<?php

declare(strict_types=1);

final class OrderResult
{
    private function __construct(
        public readonly bool $success,
        public readonly ?int $orderId = null,
        public readonly ?string $orderNumber = null,
        public readonly ?string $message = null,
        public readonly ?array $errors = null,
        public readonly ?array $data = null,
        public readonly ?OrderStatus $previousStatus = null,
        public readonly ?OrderStatus $newStatus = null,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public static function success(
        int $orderId,
        ?string $orderNumber = null,
        ?string $message = null,
        ?array $data = null,
        ?OrderStatus $previousStatus = null,
        ?OrderStatus $newStatus = null,
    ): self {
        return new self(
            success: true,
            orderId: $orderId,
            orderNumber: $orderNumber,
            message: $message ?? 'Order operation completed successfully',
            data: $data,
            previousStatus: $previousStatus,
            newStatus: $newStatus,
        );
    }

    public static function error(
        string $message,
        ?array $errors = null,
        ?array $data = null,
    ): self {
        return new self(
            success: false,
            message: $message,
            errors: $errors,
            data: $data,
        );
    }

    public static function validationError(
        array $errors,
        string $message = 'Validation failed',
        ?array $data = null,
    ): self {
        return new self(
            success: false,
            message: $message,
            errors: $errors,
            data: $data,
        );
    }
}