<?php

declare(strict_types=1);

use Brick\Money\Money;

final class StockEventResponse extends AbstractBaseEntityResponse
{
    public function __construct(
        array $image,
        ?StockEventShow $event,
        private readonly HtmlSectionPresentationService $presenter,
        private readonly EntityFactory $entityFactory,
        bool $isDefault,
    ) {
        parent::__construct($image, $event, $isDefault);
    }

    public function getEntity(): ?StockEventShow
    {
        /* @var StockEventShow|null */
        return parent::getEntity();
    }

    /**
     * @return StockMovementDto[]
     */
    public function getMovementEntities(): array
    {
        $event = $this->getEntity();
        if ($event === null) {
            return [];
        }

        return array_map(
            fn (StockMovementShow $m) => $this->buildMovementDto($m),
            $event->getMovements(),
        );
    }

    public function getPresentationData(): array
    {
        $event = $this->getEntity();
        if ($event === null) {
            return [];
        }

        return [
            'id' => $this->presenter->showField($event, 'id'),
            'event_type' => $this->presenter->showField($event, 'event_type'),
            'reference_type' => $this->presenter->showField($event, 'reference_type'),
            'reference_number' => $this->presenter->showField($event, 'reference_number'),
            'warehouse' => $this->warehouseData($event),
            'performed_by' => $this->performedByData($event),
            'occurred_at' => $this->presenter->showField($event, 'occurred_at'),
            'notes' => $event->getNotes(),
            'status' => $this->presenter->showField($event, 'event_status'),
            'receipt' => $this->receiptData($event),
            'movements' => array_map(
                fn (StockMovementShow $m) => $this->movementToArray($m),
                $event->getMovements(),
            ),
        ];
    }

    // ─── DTO construction ───────────────────────────────────

    private function buildMovementDto(StockMovementShow $m): StockMovementDto
    {
        $product = $m->getProduct();
        $variant = $m->getVariant();
        $quantity = $m->getQuantity();

        return $this->entityFactory->createFromClient(
            StockMovementDto::class,
            [
                'id' => $m->getId(),
                'product_id' => $product->getId(),
                'variant_id' => $variant?->getId(),
                'quantity' => $m->getQuantity(),
                'item_condition' => $m->getItemCondition()->value,
                'warehouse_id' => $this->presenter->showRelated($m, 'warehouse', 'id'),
                'product_name' => $this->presenter->showField($product, 'name'),
                'product_sku' => $this->presenter->showField($product, 'sku'),
                'product_thumbnail_url' => $this->presenter->showField($product, 'main_image'),
                'product_thumbnail_alt' => $this->presenter->showField($product, 'name'),

                'variant_sku_label' => $variant !== null
                    ? $this->presenter->showField($variant, 'variation_sku')
                    : '—',
                'quantity_label' => $quantity >= 0 ? '+' . $quantity : (string) $quantity,
                'stock_change_label' => sprintf('%d → %d', $m->getPreviousQuantity(), $m->getNewQuantity()),
                'item_condition_label' => $this->presenter->showField($m, 'item_condition'),
                'unit_cost_display' => $this->buildUnitCostDisplay($m),
                'line_total_display' => $this->buildLineTotalDisplay($m),
            ],
        );
    }

    private function buildUnitCostDisplay(StockMovementShow $m): string
    {
        $cost = $m->getUnitCost();
        if ($cost === null) {
            return '—';
        }
        return (string) $this->presenter->show($m, $cost, 'unit_cost');
    }

    private function buildLineTotalDisplay(StockMovementShow $m): string
    {
        $total = $this->getLineTotal($m);
        if ($total === null) {
            return '—';
        }
        return $m->getPresenterFactory()->displayValue($total);
    }

    // ─── Array-format movements (for getPresentationData) ───

    private function movementToArray(StockMovementShow $m): array
    {
        return [
            'id' => (string) $this->presenter->showField($m, 'id'),
            'product' => [
                'name' => $this->presenter->showRelated($m, 'product', 'name'),
                'sku' => $this->presenter->showRelated($m, 'product', 'sku'),
                'image' => $this->presenter->showRelated($m, 'product', 'main_image'),
            ],
            'variant_sku' => $this->presenter->showRelated($m, 'variant', 'variation_sku') ?? '—',
            'quantity' => $m->getQuantity(),
            'stock_change' => sprintf('%d → %d', $m->getPreviousQuantity(), $m->getNewQuantity()),
            'condition' => $this->presenter->showField($m, 'item_condition'),
            'unit_cost' => $this->buildUnitCostDisplay($m),
            'line_total' => $this->buildLineTotalDisplay($m),
        ];
    }

    // ─── Event-level sub-builders ───────────────────────────

    private function warehouseData(StockEventShow $event): ?array
    {
        $w = $event->getWarehouse();
        if ($w === null) {
            return null;
        }
        return [
            'id' => $this->presenter->showField($w, 'id'),
            'name' => $this->presenter->showField($w, 'name'),
            'code' => $this->presenter->showField($w, 'code'),
        ];
    }

    private function performedByData(StockEventShow $event): ?array
    {
        $u = $event->getPerformedBy();
        if ($u === null) {
            return null;
        }
        return [
            'id' => $this->presenter->showField($u, 'id'),
            'name' => $u->getFullName(),
            'email' => $this->presenter->showField($u, 'email'),
        ];
    }

    private function receiptData(StockEventShow $event): ?array
    {
        $r = $event->getStockReceipt();
        if ($r === null) {
            return null;
        }
        return [
            'quality_status' => $this->presenter->showField($r, 'quality_status'),
            'inspection_date' => $this->presenter->showField($r, 'inspection_date'),
            'quality_notes' => $this->presenter->showField($r, 'quality_notes'),
            'attachment_path' => $this->presenter->showField($r, 'attachment_path'),
        ];
    }

    private function getLineTotal(StockMovementShow $m): ?Money
    {
        $unitCost = $m->getUnitCost();
        if ($unitCost === null) {
            return null;
        }
        return $unitCost->multipliedBy(abs($m->getQuantity()));
    }

    private function buildVariantSkuLabel(StockMovementShow $m): string
    {
        $variant = $m->getVariant();
        if ($variant === null) {
            return '—';
        }
        return (string) $this->presenter->showField($variant, 'variation_sku');
    }

    private function buildProductThumbnailUrl(StockMovementShow $m): string
    {
        $product = $m->getProduct();
        if ($product === null) {
            return '';
        }
        return (string) $this->presenter->showField($product, 'main_image');
    }
}