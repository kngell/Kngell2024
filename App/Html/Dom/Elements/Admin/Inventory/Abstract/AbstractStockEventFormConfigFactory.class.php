<?php

declare(strict_types=1);

abstract class AbstractStockEventFormConfigFactory extends AbstractFormConfigFactory
{
    public function __construct(
        private IconBuilder $iconBuilder,
        private FileMetadataService $metadataService,
        EntityMetaRegistry $entityMeta,
    ) {
        parent::__construct($entityMeta);
    }

    // ─── Metadata ───────────────────────────────────────────

    #[Override]
    public function headerTitle(): string
    {
        return match ($this->eventType()) {
            StockEventType::RECEIPT => 'Stock Receipt',
            StockEventType::SALE => 'Stock Sale',
            StockEventType::TRANSFER => 'Stock Transfer',
            StockEventType::CYCLE_COUNT => 'Cycle Count',
            StockEventType::ADJUSTMENT => 'Stock Adjustment',
            StockEventType::RETURN => 'Stock Return',
            StockEventType::WRITE_OFF => 'Write-Off',
            default => 'Stock Event',
        };
    }

    #[Override]
    public function breadcrumbs(): array
    {
        return [
            'Dashboard',
            'Inventory',
            match ($this->eventType()) {
                StockEventType::RECEIPT => 'Stock Receipt',
                StockEventType::SALE => 'Stock Sale',
                StockEventType::TRANSFER => 'Stock Transfer',
                StockEventType::CYCLE_COUNT => 'Cycle Count',
                StockEventType::ADJUSTMENT => 'Stock Adjustment',
                StockEventType::RETURN => 'Stock Return',
                StockEventType::WRITE_OFF => 'Write-Off',
                default => 'Stock Event',
            },
        ];
    }

    protected function entityKey(): ?EntityKey
    {
        return EntityKey::STOCK_EVENT;
    }

    protected function getAssets(): array
    {
        return [
            'assets' => [
                'js/librairies/librairy',
                'js/backend/main/main',
                'js/backend/pages/table-list',
                'js/backend/pages/stock-event-main',
                'css/librairies/librairy',
                'css/backend/admin/admin',
                'css/backend/admin/pages/stock-event',
                // 'css/backend/admin/pages/table-list',
                'css/backend/admin/pages/confirm-deletion',
            ],

            'sectionClass' => 'stock-event',
        ];
    }

    abstract protected function eventType(): StockEventType;

    // ─── Form identity ──────────────────────────────────────

    #[Override]
    protected function formId(): ?string
    {
        return sprintf('stock-event-%s-form-id', $this->eventType()->value);
    }

    #[Override]
    protected function formName(): ?string
    {
        return sprintf('stock-event-%s-form', $this->eventType()->value);
    }

    #[Override]
    protected function formClass(): array
    {
        return ['stock-form'];
    }

    #[Override]
    protected function getFormContainerClass(): array
    {
        return ['stock-event__body'];
    }

    #[Override]
    protected function footerClass(): array
    {
        return ['stock-event__footer'];
    }

    #[Override]
    protected function getDisplayKey(): ?string
    {
        return 'mainForm';
    }

    protected function showProgressBar(): bool
    {
        return true;
    }
    // ─── Submit ─────────────────────────────────────────────

    #[Override]
    protected function submitText(): string
    {
        return match ($this->eventType()) {
            StockEventType::RECEIPT => 'Save Receipt',
            StockEventType::SALE => 'Save Sale',
            StockEventType::TRANSFER => 'Save Transfer',
            StockEventType::CYCLE_COUNT => 'Save Cycle Count',
            StockEventType::ADJUSTMENT => 'Save Adjustment',
            StockEventType::RETURN => 'Save Return',
            StockEventType::WRITE_OFF => 'Save Write-Off',
            default => 'Save',
        };
    }

    #[Override]
    protected function submitIcon(): string
    {
        return 'icon-save';
    }

    protected function defaultInputLayoutName(): ?string
    {
        return 'input';
    }

    protected function getFieldLayouts(): array
    {
        return [
            'input' => new FieldLayout(),
            'checkbox' => new FieldCheckboxLayout(),
            'custom-select' => new CustomSelectLayout(),
        ];
    }

    protected function getFieldHandlers(): array
    {
        return [
            new InputFieldHandler(),
            new TextareaFieldHandler(),
            new DropzoneFieldHandler(
                $this->metadataService,
                $this->iconBuilder,
            ),
            new NativeSelectFieldHandler(),
            new ToggleSwitchHandler(),
            new CustomSelectFieldHandler(),
        ];
    }

    protected function getDropzoneRenderer(): ?DropzoneRenderer
    {
        return new DropzoneRenderer(
            $this->metadataService,
            $this->iconBuilder,
        );
    }

    #[Override]
    protected function defaultSectionIcon(): string
    {
        return 'icon-edit';
    }
    // ─── Hidden fields ──────────────────────────────────────

    /**
     * @return FormFieldConfig[]
     */
    #[Override]
    protected function getHiddenFields(): array
    {
        return [
            FormFieldConfig::create(
                name: 'id',
                type: 'hidden',
            ),
            FormFieldConfig::create(
                name: 'stock_event_type',
                type: 'hidden',
            )->setAttributes(['value' => $this->eventType()->value]),
            FormFieldConfig::create(
                name: 'st_receipt_id',
                type: 'hidden',
            )->setMap('stock_receipt.id'),
        ];
    }

    // ─── Attributes ─────────────────────────────────────────

    #[Override]
    protected function customAttributes(): array
    {
        return [
            'data-validate' => 'true',
            'data-validation-rules' => 'stockEventRules',
            'data-form-type' => 'stock-event',
            'data-event-type' => $this->eventType()->value,
        ];
    }

    // ─── Overridable hooks ──────────────────────────────────

    #[Override]
    protected function tabConfig(): ?TabConfig
    {
        return null;
    }

    #[Override]
    protected function sectionGroupManager(): ?SectionGroupManager
    {
        return null;
    }
}