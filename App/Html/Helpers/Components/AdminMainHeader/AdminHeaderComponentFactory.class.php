<?php

declare(strict_types=1);
final class AdminHeaderComponentFactory
{
    public function __construct(
        private readonly AdminHeaderTopFactory $factory,
    ) {
    }

    public function create(
        HtmlBuilder $htmlBuilder,
        string $deleteAction,
        HeaderEditingContext $editing,
    ): AdminHeaderComponent {
        return new AdminHeaderComponent(
            htmlBuilder: $htmlBuilder,
            factory: $this->factory,
            editing: $editing,
            deleteAction: $deleteAction,
        );
    }
}
