<?php

declare(strict_types=1);

final class AdminHeaderTopFactory
{
    public function __construct(
        private readonly ButtonBuilder $buttonBuilder,
        private readonly SearchBoxComponent $searchBox,
    ) {
    }

    public function createTop(HtmlBuilder $builder): AdminHeaderTop
    {
        return new AdminHeaderTop(
            $builder,
            $this->buttonBuilder,
            new Breadcrumbs($builder),
        );
    }

    public function createBottom(HtmlBuilder $builder): AdminHeaderBottom
    {
        return new AdminHeaderBottom(
            $builder,
            $this->searchBox,
            $this->buttonBuilder,
        );
    }
}