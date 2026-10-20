<?php

declare(strict_types=1);

class AdminHeaderBottom implements StandAloneComponentInterface
{
    private ?SearchBoxConfig $searchBoxConfig = null;
    private ?AdminHeaderConfig $config = null;

    public function __construct(
        private readonly HtmlBuilder $htmlBuilder,
        private readonly SearchBoxComponent $searchBox,
        private readonly ButtonBuilder $buttonBuilder,
    ) {
    }

    public function withSearchBoxConfig(SearchBoxConfig $config): self
    {
        $this->searchBoxConfig = $config;
        return $this;
    }

    public function withConfig(AdminHeaderConfig $config): self
    {
        $this->config = $config;
        return $this;
    }

    public function build(mixed $params = null): ?AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $children = [];

        if ($this->searchBoxConfig !== null) {
            $box = $this->searchBox
                ->withConfig($this->searchBoxConfig)
                ->build();
            if ($box !== null) {
                $children[] = $box;
            }
        }

        $children[] = $this->buildFilters();
        $class = $this->config->headerClassBottom ?? ['admin-search-filter'];

        return $html->div()
            ->class(...$class)
            ->add(...$children);
    }

    private function buildFilters(): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $calendar = $this->buttonBuilder->fresh()->add(
            type: 'button',
            label: 'Select Dates',
            buttonStyle: 'secondary',
            buttonSize: 'md-compact',
            icon: 'icon-calendar',
            ariaLabel: 'Select Dates',
            buttonClass: ['right__date-picker'],
        )->build();

        $filter = $this->buttonBuilder->fresh()->add(
            type: 'button',
            label: 'Filters',
            buttonStyle: 'secondary',
            buttonSize: 'md-compact',
            icon: 'icon-slider',
            ariaLabel: 'Filters',
            buttonClass: ['right__filter'],
        )->build();

        return $html->div()->class('right')->add($calendar, $filter);
    }
}