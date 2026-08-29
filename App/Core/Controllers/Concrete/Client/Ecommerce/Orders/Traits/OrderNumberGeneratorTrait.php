<?php

declare(strict_types=1);

trait OrderNumberGeneratorTrait
{
    private function getUniqueOrderNumber(
        Model $model,
        ?string $prefix = null,
        ?int $maxAttempts = null,
    ): string {
        $prefix = $prefix ?? $this->getOrderNumberPrefix();
        $maxAttempts = $maxAttempts ?? 5;
        $attempt = 0;

        do {
            $orderNumber = $this->generateOrderNumber($prefix);
            $attempt++;
        } while ($this->orderNumberExists($model, $orderNumber) && $attempt < $maxAttempts);

        if ($this->orderNumberExists($model, $orderNumber)) {
            return $this->generateFallbackOrderNumber();
        }

        return $orderNumber;
    }

    private function orderNumberExists(Model $model, string $orderNumber): bool
    {
        return $model->exists(['order_number' => $orderNumber]);
    }

    private function generateOrderNumber(?string $prefix = null): string
    {
        $prefix = $prefix ?? $this->getOrderNumberPrefix();
        $today = date('Ymd');
        $random = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        return "{$prefix}{$today}-{$random}";
    }

    private function generateFallbackOrderNumber(): string
    {
        $today = date('Ymd');
        $random = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        return "ORD-{$today}-{$random}";
    }

    private function getOrderNumberPrefix(): string
    {
        return 'ORD-';
    }
}