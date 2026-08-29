<?php

declare(strict_types=1);

use Brick\Money\Money;

final class CheckoutDataManager
{
    private const string CHECKOUT_DATA_KEY = 'checkout_data';
    private const string DATETIME_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private readonly SessionInterface $session,
    ) {
    }

    public function getData(): CheckoutData
    {
        $data = $this->session->get(self::CHECKOUT_DATA_KEY, []);

        // ✅ Convert string dates back to DateTimeImmutable objects
        if (isset($data['createdAt']) && is_string($data['createdAt'])) {
            $data['createdAt'] = new DateTimeImmutable($data['createdAt']);
        } else {
            $data['createdAt'] = new DateTimeImmutable();
        }

        if (isset($data['updatedAt']) && is_string($data['updatedAt'])) {
            $data['updatedAt'] = new DateTimeImmutable($data['updatedAt']);
        } else {
            $data['updatedAt'] = new DateTimeImmutable();
        }

        // ✅ Handle Money objects if they were stored as strings
        if (isset($data['subtotal']) && is_array($data['subtotal'])) {
            $data['subtotal'] = Money::of($data['subtotal']['amount'], $data['subtotal']['currency']);
        }

        if (isset($data['shippingCost']) && is_array($data['shippingCost'])) {
            $data['shippingCost'] = Money::of($data['shippingCost']['amount'], $data['shippingCost']['currency']);
        }

        if (isset($data['tax']) && is_array($data['tax'])) {
            $data['tax'] = Money::of($data['tax']['amount'], $data['tax']['currency']);
        }

        if (isset($data['discount']) && is_array($data['discount'])) {
            $data['discount'] = Money::of($data['discount']['amount'], $data['discount']['currency']);
        }

        if (isset($data['total']) && is_array($data['total'])) {
            $data['total'] = Money::of($data['total']['amount'], $data['total']['currency']);
        }

        return new CheckoutData($data);
    }

    public function saveData(CheckoutData $data): void
    {
        $arrayData = $data->toArray();

        // ✅ Convert DateTimeImmutable objects to strings
        if ($data->getCreatedAt() instanceof DateTimeImmutable) {
            $arrayData['createdAt'] = $data->getCreatedAt()->format(self::DATETIME_FORMAT);
        }

        if ($data->getUpdatedAt() instanceof DateTimeImmutable) {
            $arrayData['updatedAt'] = $data->getUpdatedAt()->format(self::DATETIME_FORMAT);
        }

        // ✅ Convert Money objects to arrays for serialization
        if ($data->getSubtotal() instanceof Money) {
            $arrayData['subtotal'] = [
                'amount' => (string) $data->getSubtotal()->getAmount(),
                'currency' => $data->getSubtotal()->getCurrency()->getCurrencyCode(),
            ];
        }

        if ($data->getShippingCost() instanceof Money) {
            $arrayData['shippingCost'] = [
                'amount' => (string) $data->getShippingCost()->getAmount(),
                'currency' => $data->getShippingCost()->getCurrency()->getCurrencyCode(),
            ];
        }

        if ($data->getTax() instanceof Money) {
            $arrayData['tax'] = [
                'amount' => (string) $data->getTax()->getAmount(),
                'currency' => $data->getTax()->getCurrency()->getCurrencyCode(),
            ];
        }

        if ($data->getDiscount() instanceof Money) {
            $arrayData['discount'] = [
                'amount' => (string) $data->getDiscount()->getAmount(),
                'currency' => $data->getDiscount()->getCurrency()->getCurrencyCode(),
            ];
        }

        if ($data->getTotal() instanceof Money) {
            $arrayData['total'] = [
                'amount' => (string) $data->getTotal()->getAmount(),
                'currency' => $data->getTotal()->getCurrency()->getCurrencyCode(),
            ];
        }

        $this->session->set(self::CHECKOUT_DATA_KEY, $arrayData);
    }

    public function getRawData(): array
    {
        return $this->session->get(self::CHECKOUT_DATA_KEY, []);
    }

    public function getStep(string $step): ?array
    {
        $data = $this->getData();
        return $data->getSteps()[$step] ?? null;
    }

    public function saveStep(string $step, array $stepData): void
    {
        $data = $this->getData();
        $steps = $data->getSteps();
        $steps[$step] = $stepData;
        $data->setSteps($steps);

        // ✅ Update the updatedAt timestamp
        $data->setUpdatedAt(new DateTimeImmutable());

        $this->saveData($data);
    }

    public function update(string $key, mixed $value): void
    {
        $data = $this->getData();

        // Use setter methods
        $method = 'set' . ucfirst($key);
        if (method_exists($data, $method)) {
            $data->$method($value);

            // ✅ Update the updatedAt timestamp
            $data->setUpdatedAt(new DateTimeImmutable());

            $this->saveData($data);
        }
    }

    public function clear(): void
    {
        $this->session->delete(self::CHECKOUT_DATA_KEY);
    }

    public function isComplete(): bool
    {
        $data = $this->getData();
        return $data->isComplete();
    }

    public function getProgress(): float
    {
        $data = $this->getData();
        return $data->getProgress();
    }
}