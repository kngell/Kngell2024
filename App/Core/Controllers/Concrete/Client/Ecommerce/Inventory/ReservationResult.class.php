<?php

declare(strict_types=1);

final class ReservationResult
{
    private function __construct(
        public readonly bool $success,
        public readonly ?InventoryReservation $reservation = null,
        public readonly ?string $message = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?array $data = null,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public static function success(InventoryReservation $reservation, string $message = '', array $data = []): self
    {
        return new self(
            success: true,
            reservation: $reservation,
            message: $message,
            data: $data,
        );
    }

    public static function failure(string $errorMessage, string $errorCode = '', array $data = []): self
    {
        return new self(
            success: false,
            errorMessage: $errorMessage,
            errorCode: $errorCode,
            data: $data,
        );
    }
}

final class StockResult
{
    private function __construct(
        public readonly bool $success,
        public readonly ?StockLevel $stockLevel = null,
        public readonly ?string $message = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?array $data = null,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public static function success(StockLevel $stockLevel, string $message = '', array $data = []): self
    {
        return new self(
            success: true,
            stockLevel: $stockLevel,
            message: $message,
            data: $data,
        );
    }

    public static function failure(string $errorMessage, string $errorCode = '', array $data = []): self
    {
        return new self(
            success: false,
            errorMessage: $errorMessage,
            errorCode: $errorCode,
            data: $data,
        );
    }
}