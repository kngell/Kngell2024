<?php

declare(strict_types=1);

use Ramsey\Uuid\UuidInterface;

abstract class AbstractTableConfigFactory implements TableConfigProviderInterface
{
    private ?EntityMeta $currentMeta = null;

    public function __construct(
        protected readonly HtmlSectionPresentationService $presenter,
        private readonly EntityMetaRegistry $entityMeta,
    ) {
    }

    public function createTableConfig(): TableConfig
    {
        return new TableConfig(
            entityKey: $this->entityDescriptor()->key,
            jsAttributes: $this->jsAttributes(),
            captionText: $this->captionText(),
            expectedControllerClass: $this->expectedController(),
            columns: $this->columns(),
            assets: $this->getAssets(),
        );
    }

    public function createHeaderConfig(): AdminHeaderConfig
    {
        $e = $this->entityDescriptor();

        return new AdminHeaderConfig(
            title: "{$e->displayName} List Manager",
            breadcrumbs: ['Dashboard', $e->displayName],
            primaryActions: $this->primaryActions(),
            headerClass: $this->tableHeaderClass(),
            headerClassTop: $this->headerClassTop(),
            headerClassBottom: $this->headerClassBottom(),
            searchBoxConfig: $this->searchBoxConfig(),
        );
    }

    protected function searchPlaceholder(): string
    {
        return "Search {$this->entityDescriptor()->plural}...";
    }

    protected function searchBoxConfig(): SearchBoxConfig
    {
        return new SearchBoxConfig(
            formAction: $this->searchBoxFormAction(),
            placeholder: "Search {$this->entityDescriptor()->plural}...",
            formMethod: 'POST',
            formName: 'search-form',
            inputName: $this->searchBoxInputName() ?? 'search',
            formId: $this->searchBoxFormId(),
        );
    }

    protected function tableHeaderClass(): array
    {
        $meta = $this->getEntityMeta();
        $table = $meta?->table ?? null;
        if ($table !== null && $table->headerClass !== null) {
            return $table->headerClass;
        }
        return ['table-list__header'];
    }

    protected function headerClassTop(): array
    {
        $meta = $this->getEntityMeta();
        $table = $meta?->table ?? null;
        if ($table !== null && $table->headerClassTop !== null) {
            return $table->headerClassTop;
        }
        return ['table-list__header-top'];
    }

    protected function headerClassBottom(): array
    {
        $meta = $this->getEntityMeta();
        $table = $meta?->table ?? null;
        if ($table !== null && $table->headerClassBottom !== null) {
            return $table->headerClassBottom;
        }
        return ['table-list__header-bottom'];
    }

    protected function searchBoxFormAction(): string
    {
        return  $this->entityDescriptor()->path('search');
    }

    protected function searchBoxFormId(): ?string
    {
        return null;
    }

    protected function searchBoxInputName(): ?string
    {
        return null;
    }

    // ─── Public API: three independent products ──────────────
    protected function getEntityMeta(): EntityMeta
    {
        if ($this->currentMeta === null) {
            $this->currentMeta = $this->entityMeta->get($this->entityKey(), $this->getBlockType());
        }
        return $this->currentMeta;
    }

    protected function entityDescriptor(): EntityDescriptor
    {
        $meta = $this->getEntityMeta();

        return new EntityDescriptor(
            key: $meta->key->value,
            displayName: $meta->displayName,
            plural: $meta->plural,
            basePath: $meta->basePath,
        );
    }

    protected function getBlockType(): ?BlockType
    {
        return null;
    }

    abstract protected function entityKey(): EntityKey;

    protected function getAssets(): array
    {
        return [
        ];
    }

    // ─── Required by subclasses ──────────────────────────────

    /** @return TableColumn[] */
    abstract protected function columns(): array;

    abstract protected function expectedController(): string;

    abstract protected function captionText(): string;

    // ─── Overridable defaults ────────────────────────────────

    /** @return array<string, string> */
    protected function jsAttributes(): array
    {
        $e = $this->entityDescriptor();
        return [
            'data-table-type' => $e->key,
            'data-entity-name' => $e->key,
            'data-entity-display-name' => $e->displayName,
            'data-entity-name-plural' => $e->plural,
            'data-empty-title' => "No {$e->displayName} found",
            'data-empty-message' => "Get started by adding your first {$e->key}",
            'data-empty-action-url' => $e->path('add'),
            'data-empty-action-text' => "Add {$e->displayName}",
            'data-with-flash' => 'true',
        ];
    }

    /** @return HeaderButton[] */
    protected function primaryActions(): array
    {
        $e = $this->entityDescriptor();
        $type = $e->blockType !== '' ? "/{$e->blockType}" : '';
        return [
            new HeaderButton(
                label: 'Export',
                action: $e->path('export') . $type,
                formName: "{$e->key}_export_form",
                ariaLabel: "Export {$e->key} data",
                style: 'secondary',
                icon: 'icon-export',
                requiresEntityId: true,
                class: ['export'],
            ),
            new HeaderButton(
                label: 'Add New',
                action: $e->path('add') . $type,
                formName: "{$e->key}_add_form",
                method: 'get',
                ariaLabel: "Add new {$e->key}",
                style: 'primary',
                icon: 'icon-plus',
            ),
        ];
    }

    // ─── Helpers for column closures ─────────────────────────

    protected function emptyPlaceholder(): string
    {
        return '—';
    }

    protected function rowActions(Entity $e, UuidInterface|string $id, string $confirmUrl, array $actionMethods = [], ?string $blockType = null, bool $withForm = true): array
    {
        $e = $this->entityDescriptor();
        $show = $actionMethods['show'] ?? 'show';
        $edit = $actionMethods['edit'] ?? 'edit';

        $type = $e->blockType !== '' ? "/{$e->blockType}" : '';
        $deleteAttributes = ['data-action' => 'confirm-delete'];
        if (!$withForm) {
            $token = new Token();
            $deleteAttributes = array_merge($deleteAttributes, [
                'data-modal-url' => $confirmUrl,
                'data-entity-id' => (string) $id,
                'data-id-field' => 'id',
                'data-csrf-token' => $token->getCsrfHash(8, 'delete_frm_button'),
                'data-frm-name' => 'delete_frm_button',
            ]);
            if ($blockType !== null && $blockType !== '') {
                $deleteAttributes['data-block-type'] = $blockType;
            }
        }

        return [
            new ActionDefinition(
                action: $e->path("{$id}/" . $show . $type),
                method: 'get',
                icon: 'icon-eye',
                iconLabel: 'Eye',
                iconClasses: ['eye'],
                buttonType: 'submit',
                screenReaderText: "View {$e->displayName}",
                actionClass: 'view-action',
                csrfProtected: true,
            ),
            new ActionDefinition(
                action: $e->path("{$id}/" . $edit . $type),
                method: 'get',
                icon: 'icon-edit',
                iconLabel: 'Edit',
                iconClasses: ['edit'],
                buttonType: 'submit',
                screenReaderText: "Edit {$e->displayName}",
                actionClass: 'edit-action',
                csrfProtected: true,
            ),
            new ActionDefinition(
                action: $confirmUrl,
                method: 'post',
                icon: 'icon-delete',
                iconLabel: 'Delete',
                iconClasses: ['trash'],
                buttonType: 'button',
                screenReaderText: "Delete {$e->displayName}",
                buttonCustom:  $deleteAttributes,
                csrfProtected: true,
                actionClass: 'delete',
                blockType: $blockType,
                withForm: $withForm,
            ),
        ];
    }
}