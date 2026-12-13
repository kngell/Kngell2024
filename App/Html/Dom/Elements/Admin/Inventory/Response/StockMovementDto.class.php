<?php

declare(strict_types=1);

final class StockMovementDto extends Entity implements ReadServiceResponseInterface
{
    #[DisplayFormat(obfuscate: true, obfuscationStrategy: 'hashid', nullPlaceholder: 'No ID')]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    #[NotPersisted]
    private string $defaultTableName = 'stock_movement';

    #[DisplayFormat(obfuscate: true, obfuscationStrategy: 'hashid', nullPlaceholder: 'No ID')]
    private int $productId;

    #[DisplayFormat(obfuscate: true, obfuscationStrategy: 'hashid', nullPlaceholder: 'No ID')]
    private ?int $variantId = null;

    private int $quantity;
    private string $itemCondition;

    #[DisplayFormat(obfuscate: true, obfuscationStrategy: 'hashid', nullPlaceholder: 'No ID')]
    private int $warehouseId;

    private string $productName = '';
    private string $productSku = '';
    private string $productThumbnailUrl = '';
    private string $productThumbnailAlt = '';
    private string $variantSkuLabel = '—';
    private string $quantityLabel = '0';
    private string $stockChangeLabel = '';
    private string $itemConditionLabel = '';
    private string $unitCostDisplay = '—';
    private string $lineTotalDisplay = '—';
    private int $position = 0;

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return [
            'id' => $this->obfuscated('id', $this->id),
            'product' => [
                'name' => $this->productName,
                'sku' => $this->productSku,
                'image' => $this->productThumbnailUrl,
                'image_alt' => $this->productThumbnailAlt,
            ],
            'variant_sku' => $this->variantSkuLabel,
            'quantity' => $this->quantity,
            'quantity_label' => $this->quantityLabel,
            'stock_change' => $this->stockChangeLabel,
            'condition' => $this->itemConditionLabel,
            'unit_cost' => $this->unitCostDisplay,
            'line_total' => $this->lineTotalDisplay,
        ];
    }

    public function getHiddenInput(int $rowIndex, string $fieldName, HtmlBuilder $builder): ?AbstractHtmlComponent
    {
        $propertyName = StringUtils::snakeCaseToCamelCase($fieldName);
        if (!property_exists($this, $propertyName)) {
            return null;
        }

        $value = $this->obfuscated($fieldName, $this->{$propertyName});

        return $builder
            ->input('hidden')
            ->name("movements[{$rowIndex}][{$fieldName}]")
            ->value($value === null ? '' : (string) $value);
    }

    public function getHiddenInputs(int $rowIndex, array $fieldNames, HtmlBuilder $builder): ?AbstractHtmlComponent
    {
        $hiddenInputs = [];
        foreach ($fieldNames as $fieldName) {
            $hiddenInputs[] = $this->getHiddenInput($rowIndex, $fieldName, $builder);
        }

        $obfuscatedId = $this->obfuscated('id', $this->id);

        return $builder
            ->tag('div')
            ->attribute('data-movement-id', $obfuscatedId)
            ->add(...$hiddenInputs);
    }

    /** @return string[] */
    public function getDisplayProperties(): array
    {
        return [
            'id',
            'position',
            'product_name',
            'product_sku',
            'product_thumbnail_url',
            'product_thumbnail_alt',
            'variant_sku_label',
            'quantity_label',
            'stock_change_label',
            'item_condition_label',
            'unit_cost_display',
            'line_total_display',
        ];
    }

    public function getDefaultTableName(): string
    {
        return $this->defaultTableName;
    }

    public function setDefaultTableName(string $defaultTableName): self
    {
        $this->defaultTableName = $defaultTableName;
        return $this;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getVariantId(): ?int
    {
        return $this->variantId;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getItemCondition(): string
    {
        return $this->itemCondition;
    }

    public function getWarehouseId(): int
    {
        return $this->warehouseId;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getProductSku(): string
    {
        return $this->productSku;
    }

    public function getProductThumbnailUrl(): string
    {
        return $this->productThumbnailUrl;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getProductThumbnailAlt(): string
    {
        return $this->productThumbnailAlt;
    }

    public function getVariantSkuLabel(): string
    {
        return $this->variantSkuLabel;
    }

    public function getQuantityLabel(): string
    {
        return $this->quantityLabel;
    }

    public function getStockChangeLabel(): string
    {
        return $this->stockChangeLabel;
    }

    public function getItemConditionLabel(): string
    {
        return $this->itemConditionLabel;
    }

    public function getUnitCostDisplay(): string
    {
        return $this->unitCostDisplay;
    }

    public function getLineTotalDisplay(): string
    {
        return $this->lineTotalDisplay;
    }
}