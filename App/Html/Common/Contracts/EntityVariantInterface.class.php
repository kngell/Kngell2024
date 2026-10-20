<?php

declare(strict_types=1);

interface EntityVariantInterface
{
    public function value(): string;

    public function titleForNew(): string;

    public function titleForEdit(): string;

    public function addRoute(): string;

    public function editRoute(int|string $id): string;

    public function listRoute(): string;
}