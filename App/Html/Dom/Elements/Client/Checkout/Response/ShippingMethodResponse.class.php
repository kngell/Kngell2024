<?php

declare(strict_types=1);

use Brick\Money\Money;

class ShippingMethodResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    private Money $cartTotal;
    private string $currency = 'EUR';
    private Weight $cartWeight;
    private ?ShippingRate $primaryRate = null;
    private ?ShippingZoneShow $primaryZone = null;

    public function __construct(
        array $image,
        ?ShippingMethodShow $shippingMethodShow,
        private readonly MoneyManager $moneyManager,
        CartData $cartData,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $shippingMethodShow, $isDefault);

        $this->cartTotal = $cartData->totalPrice;
        $this->currency = $this->cartTotal->getCurrency()->getCurrencyCode();
        $this->cartWeight = $this->calculateCartWeight($cartData);

        $entity = $this->getEntity();
        if ($entity !== null) {
            $rates = $entity->getShippingRate();
            $zones = $entity->getShippingZone();
            $this->primaryRate = !empty($rates) ? $rates[0] : null;
            $this->primaryZone = !empty($zones) ? $zones[0] : null;
        }
    }

    public function getEntity(): ?ShippingMethodShow
    {
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        $calculatedRate = $this->getCalculatedRateMoney();

        return [
            'id' => $this->getId(),
            'code' => $this->getCode(),
            'name' => $this->getName(),
            'description' => $this->getDescription(),
            'carrier' => $this->getCarrier(),
            'is_default' => $this->isDefault(),
            'is_selected' => $this->isSelected(),
            'is_available' => $this->isAvailable(),
            'rate' => [
                'calculated' => (float) $calculatedRate->getAmount()->toFloat(),
                'calculated_formatted' => $this->moneyManager->format($calculatedRate),
                'display' => $this->getRateDisplay(),
            ],
            'delivery' => [
                'estimate' => $this->getDeliveryEstimate(),
                'expected_date' => $this->getExpectedDeliveryDate(),
            ],
            'zone' => [
                'name' => $this->getZoneName(),
                'countries' => $this->getZoneCountries(),
            ],
            'cart' => [
                'weight' => $this->cartWeight->toArray(),
            ],
        ];
    }

    // ─── Public Display Methods (preserved for CheckoutShippingMethodSection) ───

    public function getId(): string
    {
        $entity = $this->getEntity();
        return $entity !== null ? (string) $this->show($entity, 'id') : '';
    }

    public function getCode(): string
    {
        $entity = $this->getEntity();
        return $entity !== null ? (string) $this->show($entity, 'code') : '';
    }

    public function getName(): string
    {
        $entity = $this->getEntity();
        return $entity !== null ? (string) $this->show($entity, 'name') : '';
    }

    public function getRate(): string
    {
        return '???';  // preserved (dead in old code)
    }

    public function getDescription(): string
    {
        $entity = $this->getEntity();
        return $entity !== null ? (string) $this->show($entity, 'description') : '';
    }

    public function getCarrier(): string
    {
        $entity = $this->getEntity();
        return $entity !== null ? (string) $this->show($entity, 'carrier') : '';
    }

    public function getCalculatedRate(): string
    {
        return $this->moneyManager->format($this->getCalculatedRateMoney());
    }

    public function getRateDisplay(): string
    {
        if ($this->primaryRate === null) {
            return '';
        }
        if ($this->isFree()) {
            return 'Free';
        }

        $rateType = $this->primaryRate->getRateType();
        $rateValue = $this->getRateMoney($this->primaryRate);
        if ($rateValue === null) {
            return '';
        }

        return match($rateType) {
            ShippingRateType::PERCENTAGE => $rateValue->getAmount()->toFloat() . '% of subtotal',
            default => $this->moneyManager->format($this->getCalculatedRateMoney()),
        };
    }

    public function getDeliveryEstimate(): string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 'Delivery date to be confirmed';
        }

        $min = $entity->getMinDeliveryDays();
        $max = $entity->getMaxDeliveryDays();

        if ($min === null && $max === null) {
            return 'Delivery date to be confirmed';
        }
        if ($min === $max) {
            return "{$min} business day" . ($min > 1 ? 's' : '');
        }
        return "{$min}-{$max} business days";
    }

    public function getExpectedDeliveryDate(): ?string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return null;
        }
        $min = $entity->getMinDeliveryDays();
        if ($min === null) {
            return null;
        }
        $date = new DateTime();
        $date->modify("+{$min} days");
        return $date->format('M d, Y');
    }

    public function getZoneName(): string
    {
        return $this->primaryZone?->getName() ?? '';
    }

    public function getZoneCountries(): string
    {
        $countries = $this->primaryZone?->getCountry() ?? [];
        $names = array_map(fn (?Country $c) => $c?->getOfficialName() ?? '', $countries);
        return implode(', ', $names);
    }

    public function getCartWeightDisplay(): string
    {
        return $this->cartWeight->getFormatted();
    }

    public function isSelected(): bool
    {
        return $this->isDefault() && $this->isAvailable();
    }

    public function isAvailable(): bool
    {
        return $this->isInRange() && $this->isWeightValid();
    }

    public function toArray(): array
    {
        return $this->getPresentationData();
    }

    public function getCalculatedRateMoney(): Money
    {
        if ($this->primaryRate === null) {
            return $this->moneyManager->zero($this->currency);
        }

        $rateType = $this->primaryRate->getRateType();
        $rateValue = $this->getRateMoney($this->primaryRate);
        if ($rateValue === null) {
            return $this->moneyManager->zero($this->currency);
        }

        return match($rateType) {
            ShippingRateType::FREE => $this->moneyManager->zero($this->currency),
            ShippingRateType::PERCENTAGE => $this->cartTotal->multipliedBy($rateValue->getAmount()->toFloat() / 100),
            default => $rateValue,
        };
    }

    // ─── Private Helpers (unchanged) ───

    private function isFree(): bool
    {
        if ($this->primaryRate === null) {
            return false;
        }
        $rateValue = $this->getRateMoney($this->primaryRate);
        if ($rateValue === null) {
            return false;
        }
        return $this->primaryRate->getRateType() === ShippingRateType::FREE
            || $this->moneyManager->isZero($rateValue);
    }

    private function getRateMoney(ShippingRate $rate): ?Money
    {
        $rateValue = $rate->getRateValue();
        if ($rateValue instanceof Money) {
            return $rateValue;
        }
        return $this->moneyManager->createMoney(
            (string) $rateValue,
            $rate->getCurrency() ?? $this->currency,
        );
    }

    private function isInRange(): bool
    {
        if ($this->primaryRate === null) {
            return false;
        }
        $minValue = $this->primaryRate->getMinValue();
        $maxValue = $this->primaryRate->getMaxValue();
        if ($minValue !== null && $this->cartTotal->isLessThan($minValue)) {
            return false;
        }
        if ($maxValue !== null && $this->cartTotal->isGreaterThan($maxValue)) {
            return false;
        }
        return true;
    }

    private function isWeightValid(): bool
    {
        if ($this->primaryRate === null) {
            return false;
        }
        $minWeight = $this->primaryRate->getMinWeight();
        $maxWeight = $this->primaryRate->getMaxWeight();
        if ($minWeight === null && $maxWeight === null) {
            return true;
        }
        $cartWeightKg = $this->cartWeight->getValueInUnit(WeightUnits::KILOGRAM);
        if ($minWeight !== null) {
            $minWeightKg = $minWeight->getValueInUnit(WeightUnits::KILOGRAM);
            if ($cartWeightKg < $minWeightKg) {
                return false;
            }
        }
        if ($maxWeight !== null) {
            $maxWeightKg = $maxWeight->getValueInUnit(WeightUnits::KILOGRAM);
            if ($cartWeightKg > $maxWeightKg) {
                return false;
            }
        }
        return true;
    }

    private function calculateCartWeight(CartData $cartData): Weight
    {
        $totalWeightKg = 0.0;
        foreach ($cartData->items as $item) {
            if (!$item instanceof CartItem) {
                continue;
            }
            $weightString = $item->getWeight();
            $weight = $this->parseWeightFromString($weightString);
            if ($weight !== null) {
                $totalWeightKg += $weight->getValueInUnit(WeightUnits::KILOGRAM) * $item->getQuantity();
            }
        }
        return Weight::fromKilograms($totalWeightKg);
    }

    private function parseWeightFromString(string $weightString): ?Weight
    {
        $weightString = trim($weightString);
        if (preg_match('/^([\d.]+)\s*(kg|g|lb|lbs|oz|ounce|ounces)$/i', $weightString, $matches)) {
            $value = (float) $matches[1];
            $unit = strtolower($matches[2]);
            $weightUnit = match($unit) {
                'kg' => WeightUnits::KILOGRAM,
                'g' => WeightUnits::GRAM,
                'lb', 'lbs' => WeightUnits::POUND,
                'oz', 'ounce', 'ounces' => WeightUnits::OUNCE,
                default => WeightUnits::KILOGRAM,
            };
            return new Weight($value, $weightUnit);
        }
        if (is_numeric($weightString)) {
            return new Weight((float) $weightString, WeightUnits::KILOGRAM);
        }
        return null;
    }
}