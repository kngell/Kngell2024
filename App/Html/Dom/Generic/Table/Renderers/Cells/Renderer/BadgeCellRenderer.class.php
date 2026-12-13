<?php

declare(strict_types=1);

final class BadgeCellRenderer implements TableCellRendererInterface
{
    public function render(
        Mixed $entity,
        array $colDef,
        int $rowIndex,
        HtmlBuilder $builder,
    ): AbstractHtmlComponent {
        $value = isset($colDef['value']) ? ($colDef['value'])($entity) : '';
        $badgeClasses = $colDef['badgeClasses'] ?? ['badge', 'badge--warning'];

        $attributes = isset($colDef['attribute']) ? $colDef['attributes'] : [];
        $hiddenInput = isset($colDef['hiddenInput']) ? ($colDef['hiddenInput'])($entity, $rowIndex, $builder) : null;
        $td = $builder->tag('td');
        if (!empty($attributes)) {
            $td->attribute(...$attributes);
        }

        return $td
            ->class('table__body--row-cell', 'table__cell--badge')
            ->add(
                $hiddenInput,
                $builder->tag('div')
                    ->class('body-cell-badge')
                    ->add(
                        $builder->tag('span')
                            ->class(...$badgeClasses)
                            ->content((string) $value),
                    ),
            );
    }
}