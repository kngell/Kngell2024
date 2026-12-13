<?php

declare(strict_types=1);

final class StockEventResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    private array $impactSummary = [];

    public function __construct(
        array $image,
        ?StockEventShow $event,
        private readonly EntityFactory $entityFactory,
        private readonly StockCostCalculator $movementCalculator,
        private readonly StockLevelService $stockLevelService,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $event, $isDefault);
    }

    public function getEntity(): ?StockEventShow
    {
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        $event = $this->getEntity();
        if ($event === null) {
            return [];
        }

        return [
            'id' => $this->show($event, 'id'),
            'event_type' => $this->show($event, 'event_type'),
            'reference_type' => $this->show($event, 'reference_type'),
            'reference_number' => $this->show($event, 'reference_number'),
            'warehouse' => $this->warehouseData($event),
            'performed_by' => $this->performedByData($event),
            'occurred_at' => $this->show($event, 'occurred_at'),
            'notes' => $event->getNotes(),
            'status' => $this->show($event, 'event_status'),
            'receipt' => $this->receiptData($event),
        ];
    }

    /**
     * @return StockMovementDto[]
     */
    #[Override]
    public function getChildReadModels(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        $event = $this->getEntity();
        if ($event === null) {
            return [];
        }

        $movements = $event->getMovements();
        if (empty($movements)) {
            return [];
        }

        $levelResponses = $this->stockLevelService->getForTuples(
            $this->collectTupleKeys($movements),
        );

        $chain = StockQuantityChainCalculator::compute($movements, $levelResponses);
        $this->impactSummary = StockQuantityChainCalculator::computeImpactSummary($movements, $levelResponses);

        return array_map(
            fn (array $row) => $this->buildMovementDto(
                $row['movement'],
                $row['before'],
                $row['after'],
                $row['position'],
            ),
            $chain,
        );
    }

    /**
     * Fully formatted impact summary — the section just renders strings.
     *
     * @return array<int, array{
     *     product_name: string,
     *     product_sku: string,
     *     variant_label: ?string,
     *     transition_label: string,
     *     delta_label: string,
     * }>
     */
    public function getImpactSummary(): array
    {
        $this->ensureImpactSummaryComputed();

        return array_map(function (array $item): array {
            /** @var ProductShow $product */
            $product = $item['product'];
            $variant = $item['variant'];
            $delta = $item['delta'];

            return [
                'product_name' => $this->show($product, 'name'),
                'product_sku' => $this->show($product, 'sku'),
                'variant_label' => $variant !== null
                    ? $this->show($variant, 'variation_sku')
                    : null,
                'transition_label' => sprintf('%d → %d', $item['before'], $item['after']),
                'delta_label' => $delta >= 0 ? '+' . $delta : (string) $delta,
            ];
        }, $this->impactSummary);
    }

    // ─── Internals ──────────────────────────────────────────────

    private function ensureImpactSummaryComputed(): void
    {
        if ($this->impactSummary !== []) {
            return;
        }

        $event = $this->getEntity();
        if ($event === null) {
            return;
        }

        $movements = $event->getMovements();
        if (empty($movements)) {
            return;
        }

        $levelResponses = $this->stockLevelService->getForTuples(
            $this->collectTupleKeys($movements),
        );

        $this->impactSummary = StockQuantityChainCalculator::computeImpactSummary($movements, $levelResponses);
    }

    private function buildMovementDto(
        StockMovementShow $m,
        int $before,
        int $after,
        int $position,
    ): StockMovementDto {
        $product = $m->getProduct();
        $variant = $m->getVariant();
        $quantity = $m->getQuantity();

        /* @var StockMovementDto $dto */
        return $this->entityFactory->createFromClient(
            StockMovementDto::class,
            [
                'id' => $m->getId(),
                'product_id' => $product->getId(),
                'variant_id' => $variant?->getId(),
                'quantity' => $quantity,
                'item_condition' => $m->getItemCondition()->value,
                'warehouse_id' => $this->showRelated($m, 'warehouse', 'id'),
                'product_name' => $this->show($product, 'name'),
                'product_sku' => $this->show($product, 'sku'),
                'product_thumbnail_url' => $this->show($product, 'main_image'),
                'product_thumbnail_alt' => $this->show($product, 'name'),

                'position' => $position,
                'variant_sku_label' => $variant !== null
                    ? $this->show($variant, 'variation_sku')
                    : '—',
                'quantity_label' => $quantity >= 0 ? '+' . $quantity : (string) $quantity,
                'stock_change_label' => sprintf('%d → %d', $before, $after),
                'item_condition_label' => $this->show($m, 'item_condition'),
                'unit_cost_display' => $this->movementCalculator->unitCostDisplay($m),
                'line_total_display' => $this->movementCalculator->lineTotalDisplay($m),
            ],
        );
    }

    /**
     * @param StockMovementShow[] $movements
     *
     * @return string[]
     */
    private function collectTupleKeys(array $movements): array
    {
        $tupleKeys = [];
        foreach ($movements as $m) {
            $tupleKeys[] = StockLevelCalculator::tupleKey(
                $m->getProduct()->getId(),
                $m->getVariant()?->getId(),
                $m->getWarehouse()->getId(),
            );
        }
        return $tupleKeys;
    }

    private function warehouseData(StockEventShow $event): ?array
    {
        $w = $event->getWarehouse();
        if ($w === null) {
            return null;
        }

        return [
            'id' => $this->show($w, 'id'),
            'name' => $this->show($w, 'name'),
            'code' => $this->show($w, 'code'),
        ];
    }

    private function performedByData(StockEventShow $event): ?array
    {
        $u = $event->getPerformedBy();
        if ($u === null) {
            return null;
        }

        return [
            'id' => $this->show($u, 'id'),
            'name' => $u->getFullName(),
            'email' => $this->show($u, 'email'),
        ];
    }

    private function receiptData(StockEventShow $event): ?array
    {
        $r = $event->getStockReceipt();
        if ($r === null) {
            return null;
        }

        return [
            'quality_status' => $this->show($r, 'quality_status'),
            'inspection_date' => $this->show($r, 'inspection_date'),
            'quality_notes' => $this->show($r, 'quality_notes'),
            'attachment_path' => $this->show($r, 'attachment_path'),
        ];
    }
}