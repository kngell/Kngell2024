<?php

declare(strict_types=1);

final readonly class EntityCrudConfig
{
    public function __construct(
        public string $entityKey,
        public string $entityClass,
        public string $linksEnumClass,
        public ?string $validator = null,
        public ?string $saveService = null,
        public ?string $deleteService = null,
        public ?string $modelClass = null,
        public ?string $eventClass = null,
        public ?string $validationRules = null,
        public mixed $fileProcessor = null,
        public ?array $businessRules = null,
        public ?string $labelKey = null,
        public ?string $listRoute = null,
        public ?string $formFactory = null,
        public ?string $tableFactory = null,
        public ?string $adapterClass = null,
        public ?string $variantEnumClass = null,
        public ?string $variantRequestKey = null,
        public bool $variantRequired = false,
    ) {
    }
}