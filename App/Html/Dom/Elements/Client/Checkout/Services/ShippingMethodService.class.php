<?php

declare(strict_types=1);

use Brick\Money\Money;
use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<ShippingMethodShow>
 */
class ShippingMethodService extends AbstractCollectionEntityService
{
    private array $conditions = [];

    public function __construct(
        private readonly ShippingMethodShowModel $model,
        ShippingMethodShowCacheManagerFactory $factory,
        private readonly MoneyManager $moneyManager,
        private readonly UserCartItemService $cartService,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(), $logger);
    }

    #[Override]
    public function getDefaultResponse(): array
    {
        return [];
    }

    /**
     * @return ShippingMethodResponse[]
     */
    public function getShippingMethodsForCurrentCart(
        string $isoCode,
        int $limit = 50,
        int $offset = 0,
    ): array {
        $cartData = $this->cartService->getCartData();
        $cartTotal = $cartData->totalPrice ?? $this->moneyManager->zero();
        $cartWeightKg = $this->calculateCartWeightInKg($cartData);

        $this->conditions = $this->buildConditions(
            $isoCode,
            $cartTotal,
            $cartWeightKg,
            $limit,
            $offset,
        );

        return $this->get('checkout');
    }

    #[Override]
    protected function fetchEntitiesFromDbForPage(string $locator): array
    {
        $conditions = array_merge($this->conditions, [
            ConditionListMode::MODE_FRONTEND->value => true,
        ]);
        $dbResult = $this->model->all($conditions, true);
        return $dbResult->isSuccess() ? $dbResult->asClass() : [];
    }

    #[Override]
    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $dbResult = $this->model->all(['id' => $ids, ConditionListMode::MODE_FRONTEND->value => true]);
        return $dbResult->isSuccess() ? $dbResult->asClass() : [];
    }

    #[Override]
    protected function buildResponses(array $entities): array
    {
        // Compute CartData ONCE, pass to all response instances
        $cartData = $this->cartService->getCartData();

        return array_map(
            fn (Entity $entity) => new ShippingMethodResponse(
                image: [],
                shippingMethodShow: $entity instanceof ShippingMethodShow ? $entity : null,
                moneyManager: $this->moneyManager,
                cartData: $cartData,
                isDefault: $entity instanceof ShippingMethodShow ? (bool) $entity->getIsDefault() : false,
            ),
            $entities,
        );
    }

    #[Override]
    protected function createResponse(Entity $entity): ShippingMethodResponse
    {
        return new ShippingMethodResponse(
            image: [],
            shippingMethodShow: $entity instanceof ShippingMethodShow ? $entity : null,
            moneyManager: $this->moneyManager,
            cartData: $this->cartService->getCartData(),
            isDefault: false,
        );
    }

    private function buildConditions(
        string $isoCode,
        Money $cartTotal,
        float $cartWeightKg,
        ?int $limit = null,
        ?int $offset = null,
    ): array {
        $cartTotalAmount = (float) $cartTotal->getAmount()->toFloat();

        $conditions = [
            'shipping_rate.is_active' => true,
            'shipping_zone.is_active' => true,
            'country.is_active' => true,
            'country.iso_code' => $isoCode,
            '(', 'shipping_rate.min_value IS NULL', 'OR', 'shipping_rate.min_value', '<=', $cartTotalAmount, ')',
            'AND',
            '(', 'shipping_rate.max_value IS NULL', 'OR', 'shipping_rate.max_value', '>=', $cartTotalAmount, ')',
            'AND',
            '(', 'shipping_rate.min_weight IS NULL', 'OR', 'shipping_rate.min_weight', '<=', $cartWeightKg, ')',
            'AND',
            '(', 'shipping_rate.max_weight IS NULL', 'OR', 'shipping_rate.max_weight', '>=', $cartWeightKg, ')',
        ];

        if ($limit !== null) {
            $conditions['limit'] = $limit;
        }
        if ($offset !== null) {
            $conditions['offset'] = $offset;
        }

        $conditions[ConditionListMode::MODE_FRONTEND->value] = true;

        return $conditions;
    }

    private function calculateCartWeightInKg(CartData $cartData): float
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
        return $totalWeightKg;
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