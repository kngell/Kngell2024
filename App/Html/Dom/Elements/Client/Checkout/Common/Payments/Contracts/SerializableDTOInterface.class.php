<?php

declare(strict_types=1);
interface SerializableDTOInterface
{
    public function toArray(): array;

    public function toJson(): string;
}