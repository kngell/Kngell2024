<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class CheckoutShippingService
{
    public function __construct(
        private readonly ShippingMethodService $shippingMethodService,
        private readonly RegionContextInterface $regionContext,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getShippingMethods(CheckoutState $state): array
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

    public function getSelectedMethod(array $shippingMethods, CheckoutState $state): ?array
    {
        $selectedCode = $state->getShippingMethod();

        foreach ($shippingMethods as $method) {
            if ($method['code'] === $selectedCode) {
                return $method;
            }
        }

        return $shippingMethods[0] ?? null;
    }

    public function validateShippingMethodAvailability(CheckoutState $state, string $methodCode): bool
    {
        $methods = $this->getShippingMethods($state);

        foreach ($methods as $method) {
            if ($method['code'] === $methodCode) {
                return true;
            }
        }

        return false;
    }
}