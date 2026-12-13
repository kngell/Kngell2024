<?php

declare(strict_types=1);

interface ErrorRendererInterface
{
    public function render(Throwable $e, int $code): void;
}