<?php

declare(strict_types=1);

final readonly class AdminHeaderConfig
{
    /**
     * @param string[]       $breadcrumbs
     * @param HeaderButton[] $primaryActions
     * @param string[]       $headerClass
     * @param string[]       $headerClassTop
     * @param string[]       $headerClassBottom
     */
    public function __construct(
        public string $title,
        public array $breadcrumbs = [],
        public array $primaryActions = [],
        public bool $showActions = true,
        public array $headerClass = [],
        public array $headerClassTop = [],
        public array $headerClassBottom = [],
        public ?SearchBoxConfig $searchBoxConfig = null,
    ) {
    }

    public function withPrimaryActions(array $primaryActions): self
    {
        return new self(
            title: $this->title,
            breadcrumbs: $this->breadcrumbs,
            primaryActions: $primaryActions,
            showActions: $this->showActions,
            headerClass: $this->headerClass,
            headerClassTop: $this->headerClassTop,
            headerClassBottom: $this->headerClassBottom,
            searchBoxConfig: $this->searchBoxConfig,
        );
    }

    public function with(array $overrides): self
    {
        return new self(
            title: $overrides['title'] ?? $this->title,
            breadcrumbs: $overrides['breadcrumbs'] ?? $this->breadcrumbs,
            primaryActions: $overrides['primaryActions'] ?? $this->primaryActions,
            showActions: $overrides['showActions'] ?? $this->showActions,
            headerClass: $overrides['headerClass'] ?? $this->headerClass,
            headerClassTop: $overrides['headerClassTop'] ?? $this->headerClassTop,
            headerClassBottom: $overrides['headerClassBottom'] ?? $this->headerClassBottom,
            searchBoxConfig: $overrides['searchBoxConfig'] ?? $this->searchBoxConfig,
        );
    }
}