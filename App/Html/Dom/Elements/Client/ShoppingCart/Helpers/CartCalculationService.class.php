<?php

declare(strict_types=1);

use Brick\Money\Money;
use Psr\Log\LoggerInterface;

final class CartCalculationService
{
    public function __construct(
        private readonly MoneyManager $moneyManager,
        private readonly TaxManager $taxManager,
        private readonly ShippingMethodService $shippingMethodService,
        private readonly RegionContextInterface $regionContext,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function calculateTotals(array $cartItems, CheckoutState $state): CartSummaryDTO
    {
        $subtotal = $this->calculateSubtotal($cartItems);
        $tax = $this->calculateTax($cartItems);
        $shipping = $this->calculateShipping($cartItems, $state);
        $discount = $this->calculateDiscount($cartItems, $state);
        $total = $this->calculateTotal($subtotal, $tax, $shipping, $discount);

        $shippingMethods = $this->getShippingMethods($state);
        $selectedMethod = $this->getSelectedShippingMethod($shippingMethods, $state);

        return new CartSummaryDTO(
            subtotal: $subtotal,
            tax: $tax,
            shipping: $shipping,
            discount: $discount,
            total: $total,
            shippingMethods: $shippingMethods,
            selectedShippingMethod: $selectedMethod,
            itemCount: $this->countItems($cartItems),
            items: $this->extractItems($cartItems),
            currency: $this->moneyManager->getCurrencyCode(),
        );
    }

    private function calculateSubtotal(array $cartItems): Money
    {
        $prices = [];

        foreach ($cartItems as $item) {
            if ($item instanceof CartResponse) {
                return $item->getTotalPrice();
            }

            if ($item instanceof CartItem) {
                $prices[] = $item->getTotalPriceWithoutTax();
            }

            if (is_array($item) && isset($item['total_price'])) {
                $prices[] = $this->moneyManager->createMoney((string) $item['total_price']);
            }
        }

        return $this->moneyManager->sum($prices);
    }

    private function calculateTax(array $cartItems): Money
    {
        $taxAmounts = [];

        foreach ($cartItems as $item) {
            if ($item instanceof CartItem) {
                $priceWithoutTax = $item->getPriceWithoutTax();
                $taxAmount = $this->taxManager->calculateTax($priceWithoutTax);
                $taxAmounts[] = $taxAmount;
            }
        }

        return $this->moneyManager->sum($taxAmounts);
    }

    private function calculateShipping(array $cartItems, CheckoutState $state): Money
    {
        $selectedCode = $state->getShippingMethod();

        if ($selectedCode) {
            $methods = $this->getShippingMethods($state);
            foreach ($methods as $method) {
                if ($method['code'] === $selectedCode) {
                    return $this->moneyManager->createMoney(
                        (string) ($method['rateCalculatedRaw'] ?? 0),
                        $this->moneyManager->getCurrencyCode(),
                    );
                }
            }
        }

        // Fallback to default
        $methods = $this->getShippingMethods($state);
        foreach ($methods as $method) {
            if ($method['isDefault'] ?? false) {
                return $this->moneyManager->createMoney(
                    (string) ($method['rateCalculatedRaw'] ?? 0),
                    $this->moneyManager->getCurrencyCode(),
                );
            }
        }

        // Fallback to first available
        if (!empty($methods)) {
            return $this->moneyManager->createMoney(
                (string) ($methods[0]['rateCalculatedRaw'] ?? 0),
                $this->moneyManager->getCurrencyCode(),
            );
        }

        return $this->moneyManager->zero();
    }

    private function calculateDiscount(array $cartItems, CheckoutState $state): Money
    {
        // TODO: Implement discount logic using state
        return $this->moneyManager->zero();
    }

    private function calculateTotal(
        Money $subtotal,
        Money $tax,
        Money $shipping,
        Money $discount,
    ): Money {
        $total = $this->moneyManager->add($subtotal, $tax);
        $total = $this->moneyManager->add($total, $shipping);
        return $this->moneyManager->subtract($total, $discount);
    }

    private function getShippingMethods(CheckoutState $state): array
    {
        $countryCode = $this->regionContext->getRegionCode() ?: 'FR';

        $shippingAddress = $state->getShippingAddress();
        if (!empty($shippingAddress['country'])) {
            $countryCode = $shippingAddress['country'];
        }

        try {
            $responses = $this->shippingMethodService->getShippingMethodsForCurrentCart(
                isoCode: $countryCode,
                limit: 50,
                offset: 0,
            );
        } catch (Exception $e) {
            $this->logger->error('Error fetching shipping methods', [
                'error' => $e->getMessage(),
                'country' => $countryCode,
            ]);
            return [];
        }

        $methods = [];
        $selectedCode = $state->getShippingMethod();

        foreach ($responses as $response) {
            if (!$response->isAvailable()) {
                continue;
            }

            $methods[] = [
                'id' => $response->getId(),
                'code' => $response->getCode(),
                'name' => $response->getName(),
                'description' => $response->getDescription(),
                'carrier' => $response->getCarrier(),
                'rateDisplay' => $response->getRateDisplay(),
                'rateCalculatedRaw' => (float) $response->getCalculatedRateMoney()->getAmount()->toFloat(),
                'deliveryEstimate' => $response->getDeliveryEstimate(),
                'expectedDeliveryDate' => $response->getExpectedDeliveryDate(),
                'isDefault' => $response->isDefault(),
                'isSelected' => $selectedCode !== null && $response->getCode() === $selectedCode,
                'zoneName' => $response->getZoneName(),
                'zoneCountries' => $response->getZoneCountries(),
            ];
        }

        return $methods;
    }

    private function getSelectedShippingMethod(array $methods, CheckoutState $state): ?array
    {
        $selectedCode = $state->getShippingMethod();

        foreach ($methods as $method) {
            if ($method['code'] === $selectedCode) {
                return $method;
            }
        }

        return $methods[0] ?? null;
    }

    private function countItems(array $cartItems): int
    {
        $count = 0;
        foreach ($cartItems as $item) {
            if ($item instanceof CartItem) {
                $count += $item->getQuantity();
            } elseif (is_array($item) && isset($item['quantity'])) {
                $count += $item['quantity'];
            } else {
                $count++;
            }
        }
        return $count;
    }

    private function extractItems(array $cartItems): array
    {
        $items = [];
        foreach ($cartItems as $item) {
            if ($item instanceof CartItem) {
                $items[] = [
                    'name' => $item->getName(),
                    'quantity' => $item->getQuantity(),
                    'price' => (float) (string) $item->getTotalPrice()->getAmount(),
                ];
            } elseif (is_array($item)) {
                $items[] = $item;
            }
        }
        return $items;
    }
}