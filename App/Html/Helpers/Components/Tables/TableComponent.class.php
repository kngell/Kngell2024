<?php

declare(strict_types=1);

/**
 * Thin standalone-component adapter over a ListTable.
 *
 * Reads its per-instance rendering options from TableComponentConfig and
 * delegates construction of the underlying ListTable to ListTableFactory.
 * Entity/column configuration is supplied separately via TableConfigProviderInterface.
 */
final class TableComponent implements StandAloneComponentInterface
{
    public function __construct(
        private readonly ListTableFactory $listTableFactory,
        private readonly TableConfigProviderInterface $tableFactory,
        private readonly HtmlBuilder $builder,
        private readonly TableComponentConfig $tableComponentConfig,
    ) {
    }

    #[Override]
    public function build(mixed $params = null): null|array|AbstractHtmlComponent
    {
        $items = is_array($params) ? $params : [];

        $listTable = $this->listTableFactory->create(
            items: $items,
            provider: $this->tableFactory,
            withFlashRenderer: $this->tableComponentConfig->isWithFlashRenderer(),
        );

        return $this->builder
            ->tag($this->tableComponentConfig->getTableWrapperTag())
            ->class(...$this->tableComponentConfig->getTableWrapperClass())
            ->add($this->builder->htmlBlock($listTable->getHtmlElements()));
    }
}