<?php

declare(strict_types=1);

final readonly class HeaderEditingContext
{
    public function __construct(
        public bool $isEditing = false,
        public ?string $idFieldName = null,
        public mixed $idValue = null,
    ) {
    }

    public static function none(): self
    {
        return new self();
    }
}