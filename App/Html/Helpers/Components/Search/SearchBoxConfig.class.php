<?php

declare(strict_types=1);

final readonly class SearchBoxConfig
{
    /**
     * @param string[]              $formClass
     * @param string[]              $inputClass
     * @param array<string, string> $formAttributes
     * @param array<string, string> $inputAttributes
     */
    public function __construct(
        public string $placeholder = 'Search...',
        public string $formAction = '',
        public string $formMethod = 'GET',
        public ?string $formName = null,
        public ?string $formId = null,
        public string $inputName = 'search',
        public array $formClass = ['search-form'],
        public array $inputClass = ['search-form__input'],
        public array $formAttributes = [],
        public array $inputAttributes = [],
        public ?ButtonConfig $buttonConfig = null,
    ) {
    }
}