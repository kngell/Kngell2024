<?php

declare(strict_types=1);

final class ActionCellRenderer implements TableCellRendererInterface
{
    public function __construct(
        private readonly IconBuilder $icon,
        private readonly ButtonBuilder $buttonBuilder,
    ) {
    }

    public function render(
        Mixed $entity,
        array $colDef,
        int $rowIndex,
        HtmlBuilder $builder,
    ): AbstractHtmlComponent {
        $entityId = isset($colDef['id']) ? ($colDef['id'])($entity) : '';
        $idField = $colDef['idField'] ?? 'public_id';

        $attributes = isset($colDef['attribute']) ? $colDef['attributes'] : [];
        $hiddenInput = isset($colDef['hiddenInput']) ? ($colDef['hiddenInput'])($entity, $rowIndex, $builder) : null;
        $hiddenInputs = isset($colDef['hiddenInputs']) ? ($colDef['hiddenInputs'])($entity, $rowIndex, $builder) : null;

        /** @var ActionDefinition[] $actions */
        $actions = $colDef['actions'] ?? [];
        $actions = $actions instanceof Closure ? $actions($entity) : $actions;

        $actionForms = array_map(
            fn (ActionDefinition $action) => $this->buildAction(
                $action,
                $entityId,
                $idField,
                $builder,
            ),
            $actions,
        );
        $td = $builder->tag('td');
        if (!empty($attributes)) {
            $td->attribute(...$attributes);
        }
        return $td
            ->class('table__body--row-cell', 'table__cell--action')
            ->add(
                $builder->tag('div')->class('body-cell-action')->add(
                    $hiddenInput ?? $hiddenInputs,
                    ...$actionForms,
                ),
            );
    }

    private function buildAction(
        ActionDefinition $action,
        mixed $entityId,
        string $idField,
        HtmlBuilder $builder,
    ): AbstractHtmlComponent {
        if (strtolower($action->method) === 'get') {
            return $builder->link()
                ->href($action->action)
                ->class('action-btn')
                ->add(
                    $this->icon->createIcon($action->icon, $action->iconLabel, $action->iconClasses),
                    $builder->tag('span')
                        ->class('visually-hidden')
                        ->content($action->screenReaderText),
                );
        }
        $hiddenFields = [];
        if ($action->blockType) {
            $hiddenFields = array_merge($hiddenFields, [
                'block_type' => $action->blockType,
            ]);
        }
        $button = $this->buttonBuilder->iconOnly(
            new Iconconfig(
                icon: $action->icon,
                iconClass: $action->iconClasses,
                ariaLabel: $action->iconLabel,
            ),
        )->add(
            type: $action->buttonType,
            buttonClass: ['action-btn', 'modal-open-btn'],
            screenReaderText: $action->screenReaderText,
            attributes: $action->buttonCustom ?? [],
        );
        if ($action->withForm) {
            $button->withForm(
                action: $action->action,
                method: $action->method,
                classes: ['body-cell-action__form', $action->actionClass],
                hiddenFields: array_merge($hiddenFields, [
                    $idField => $entityId,
                ]),
            );
        }
        return $button->build();
    }
}