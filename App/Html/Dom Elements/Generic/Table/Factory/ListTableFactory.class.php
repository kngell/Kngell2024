<?php

declare(strict_types=1);
final class ListTableFactory
{
    public function __construct(
        private readonly HtmlBuilder $builder,
        private readonly IconBuilder $iconBuilder,
        private readonly ButtonBuilder $buttonBuilder,
        private readonly SectionRenderer $sectionRenderer,
        private readonly HtmlRegularSectionManager $sectionManager,
        private readonly FlashRenderer $flashRenderer,
    ) {
    }

    /**
     * @param array<int, mixed> $items
     */
    public function create(
        array $items,
        TableConfigProviderInterface $provider,
        bool $withFlashRenderer = true,
    ): ListTable {
        $tableConfig = $provider->createTableConfig()
            ->withFlashRenderer($withFlashRenderer);

        $sectionProvider = new TableSectionProvider(
            $this->builder,
            $tableConfig,
            $this->iconBuilder,
        );

        return new ListTable(
            $items,
            $tableConfig,
            $this->builder,
            $this->iconBuilder,
            $this->sectionManager,
            $this->sectionRenderer,
            $sectionProvider,
            $this->flashRenderer,
            $this->buttonBuilder,
        );
    }
}