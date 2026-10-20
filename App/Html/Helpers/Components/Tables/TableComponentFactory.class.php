<?php

declare(strict_types=1);
final class TableComponentFactory
{
    public function __construct(
        private readonly HtmlBuilder $htmlBuilder,
        private readonly ListTableFactory $listTableFactory,
    ) {
    }

    public function create(
        TableComponentConfig $config,
        TableConfigProviderInterface $tableFactory,
    ): TableComponent {
        return new TableComponent(
            listTableFactory: $this->listTableFactory,
            tableFactory: $tableFactory,
            builder: $this->htmlBuilder,
            tableComponentConfig: $config,
        );
    }
}