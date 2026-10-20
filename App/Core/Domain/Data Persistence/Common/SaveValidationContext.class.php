<?php

declare(strict_types=1);

final class SaveValidationContext
{
    public function __construct(
        public readonly array $formData,
        public readonly array $webPaths,
        public readonly ValidationResult $validationResult,
    ) {
    }
}