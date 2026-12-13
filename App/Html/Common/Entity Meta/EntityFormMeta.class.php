<?php

declare(strict_types=1);
final readonly class EntityFormMeta
{
    /**
     * @param string[] $sections
     * @param array<string,string> $customAttributes
     * @param array{js?: string[], css?: string[], sectionClass?: string} $assets
     * @param list<array{name:string,type:string}> $hiddenFields
     */
    public function __construct(
        public string $title,
        public array $breadcrumbs,
        public ?string $sectionEnum,
        public array $sections,
        public array $hiddenFields,
        public string $formId,
        public string $formName,
        public array $formClass,
        public array $headerClass,
        public array $headerClassTop,
        public array $headerClassBottom,
        public array $bodyClass,
        public array $footerClass,
        public array $tabContainerClass,
        public array $tabLabelContainerClass,
        public array $contentContainerClass,
        public string $submitText,
        public string $submitIcon,
        public bool $showProgressBar,
        public ?string $displayKey,
        public ?string $defaultInputLayoutName,
        public string $defaultSectionIcon,
        public array $customAttributes,
        public array $assets,
        public string $template = '/main_form',
    ) {
    }
}