<?php

declare(strict_types=1);

final readonly class HeaderSectionBuilder
{
    public function __construct(
        private HtmlBuilder $htmlBuilder,
        private AdminHeaderTopFactory $adminHeaderFactory,
        private HeaderEditingContextFactory $editingContextFactory,
    ) {
    }

    /**
     * @param array<string, mixed> $legacyParams
     *
     * @return array<string, string>
     */
    public function build(
        ?AdminHeaderConfig $config,
        ?HeaderEditingContext $editing = null,
        string $deleteAction = '',
        bool $withFilters = false,
        string $searchPlaceholder = 'Search...',
    ): array {
        if ($config === null) {
            return [];
        }

        return (new AdminHeaderComponent(
            htmlBuilder:  $this->htmlBuilder,
            factory:      $this->adminHeaderFactory,
            editing:      $editing ?? HeaderEditingContext::none(),
            deleteAction: $deleteAction,
            withFilters:  $withFilters,
        ))->build([
            'headerConfig' => $config,
            'searchPlaceholder' => $searchPlaceholder,
        ]) ?? [];
    }
}
