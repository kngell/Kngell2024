<?php

declare(strict_types=1);

final class NormalCellRenderer implements TableCellRendererInterface
{
    public function render(
        Mixed $entity,
        array $colDef,
        int $rowIndex,
        HtmlBuilder $builder,
    ): AbstractHtmlComponent {
        $key = $colDef['key'];
        $value = isset($colDef['value']) ? ($colDef['value'])($entity) : '';
        $attributes = isset($colDef['attribute']) ? $colDef['attributes'] : [];
        $hiddenInput = isset($colDef['hiddenInput']) ? ($colDef['hiddenInput'])($entity, $rowIndex, $builder) : null;
        $bodyCellModifierClass = $colDef['bodyCellModifierClass'] ?? null;

        // Build body-cell class list
        $cellClasses = ['body-cell'];
        if ($bodyCellModifierClass) {
            $cellClasses[] = "body-cell--{$bodyCellModifierClass}";
        }
        $td = $builder->tag('td')
            ->class('table__body--row-cell', 'table__cell--normal');
        if (!empty($attributes)) {
            $td->attribute(...$attributes);
        }
        if (!empty($hiddenInput)) {
            $td->add($hiddenInput);
        }

        return $td->add(
            $builder->tag('div')
                    ->class(...$cellClasses)
                    ->add(
                        $builder->tag('span')->content((string) $value),
                    ),
        );
    }
}