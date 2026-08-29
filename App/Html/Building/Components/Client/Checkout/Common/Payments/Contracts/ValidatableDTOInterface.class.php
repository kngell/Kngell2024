<?php

declare(strict_types=1);

interface ValidatableDTOInterface
{
    public function validate(): void;

    public function isValid(): bool;
}