<?php

declare(strict_types=1);

abstract class AbstractSelectHandler extends AbstractSelectLikeHandler
{
    /** Form instance for the current handle() call. */
    protected ?AbstractForm $currentForm = null;

    abstract public function supports(string $fieldType): bool;

    public function handle(
        array $field,
        FormBuilder $form,
        ?AbstractForm $formInstance = null,
        null|FormConfig|PageConfig $config = null,
    ): AbstractHtmlComponent {
        $this->currentForm = $formInstance;

        try {
            return $this->buildSelectElement($field, $form, $formInstance, $config);
        } finally {
            $this->currentForm = null;
        }
    }

    protected function buildSelectElement(
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
        FormConfig|PageConfig $config,
    ): AbstractHtmlComponent {
        $this->validateField($field);

        $fieldId = $field['id'] ?? $config->getFieldId($field);
        $select = $this->createBaseSelect($field, $form, $fieldId);

        $this->configureSelect($select, $field, $form, $formInstance);
        $this->addOptionsToSelect($select, $field, $form, $formInstance);

        return $this->decorateSelect($select, $field, $form, $formInstance);
    }

    // ---- Overridable hooks ------------------------------------------------

    /**
     * Build the root component (a <select> for native, a <button> for custom).
     * Subclasses MUST override.
     */
    protected function createBaseSelect(array $field, FormBuilder $form, string $fieldId): ?AbstractHtmlComponent
    {
        return null;
    }

    /**
     * Append options (or serialize them for JS) onto the root component.
     * Default implementation appends <option> / <optgroup> nodes.
     */
    protected function addOptionsToSelect(
        AbstractHtmlComponent $select,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): void {
        $currentValue = $this->getSelectedValue($field, $formInstance);
        $options = $this->getOptionData($field, $formInstance);
        $isMultiSelect = $this->isMultiSelectField($field);
        $normalizedValue = $this->normalizeCurrentValue($currentValue, $isMultiSelect);

        foreach ($options as $optionValue => $label) {
            if ($this->shouldSkipOption($optionValue, $field)) {
                continue;
            }

            if (is_array($label)) {
                $this->addOptionGroup($select, $optionValue, $label, $field, $form, $formInstance, $normalizedValue, $isMultiSelect);
            } else {
                $this->addSingleOption($select, $optionValue, $label, $field, $form, $formInstance, $normalizedValue, $isMultiSelect);
            }
        }
    }

    protected function configureSelect(
        AbstractHtmlComponent $select,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): void {
    }

    protected function configureOption(
        AbstractHtmlComponent $option,
        string|int $optionValue,
        mixed $label,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): void {
    }

    protected function decorateSelect(
        AbstractHtmlComponent $select,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): AbstractHtmlComponent {
        return $select;
    }

    protected function isOptionDisabled(string|int $optionValue, array $field): bool
    {
        return false;
    }

    abstract protected function getSelectClasses(array $field): string;

    // ---- Option building (used by the default addOptionsToSelect) ---------

    protected function normalizeCurrentValue(null|string|array $currentValue, bool $isMultiSelect): null|string|array
    {
        if ($isMultiSelect) {
            return is_array($currentValue) ? $currentValue : [];
        }
        return is_array($currentValue) ? null : $currentValue;
    }

    protected function shouldSkipOption(string|int $optionValue, array $field): bool
    {
        return false;
    }

    protected function addOptionGroup(
        AbstractHtmlComponent $select,
        string|int $groupLabel,
        array $options,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
        null|string|array $currentValue,
        bool $isMultiSelect,
    ): void {
        $groupedOptions = [];
        foreach ($options as $key => $val) {
            $groupedOptions[] = $this->createOption(
                $key,
                $val,
                $field,
                $form,
                $formInstance,
                $currentValue,
                $isMultiSelect,
            );
        }

        $optionGroup = $form->tag('optgroup')->attr('label', (string) $groupLabel);
        $select->add($optionGroup->add(...$groupedOptions));
    }

    protected function addSingleOption(
        AbstractHtmlComponent $select,
        string|int $optionValue,
        mixed $label,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
        null|string|array $currentValue,
        bool $isMultiSelect,
    ): void {
        $select->add($this->createOption(
            $optionValue,
            $label,
            $field,
            $form,
            $formInstance,
            $currentValue,
            $isMultiSelect,
        ));
    }

    protected function createOption(
        string|int $optionValue,
        mixed $label,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
        null|string|array $currentValue,
        bool $isMultiSelect,
    ): AbstractHtmlComponent {
        $option = $form->option((string) $optionValue, (string) $label)
            ->selected($this->shouldSelectOption($currentValue, $optionValue, $field))
            ->disabled($this->isOptionDisabled($optionValue, $field));

        $this->configureOption($option, $optionValue, $label, $field, $form, $formInstance);
        return $option;
    }

    protected function getPlaceholderText(array $field): string
    {
        return $field['placeholder'] ?? ' ';
    }

    protected function validateField(array $field): void
    {
        if (!isset($field['name'])) {
            throw new InvalidArgumentException('Field must have a "name" key');
        }
    }

    protected function shouldSelectOption(
        null|string|array $currentValue,
        string|int $optionValue,
        array $field,
    ): bool {
        if ($this->isMultiSelectField($field)) {
            return $this->shouldSelectMultiOption($currentValue, $optionValue);
        }
        return $this->shouldSelectSingleOption($currentValue, $optionValue);
    }

    protected function shouldSelectMultiOption(null|string|array $currentValue, string|int $optionValue): bool
    {
        $selectedValues = is_array($currentValue) ? $currentValue : [];
        $selectedValues = array_map('strval', $selectedValues);
        $optionValueStr = (string) $optionValue;

        if ($optionValueStr === '') {
            return false;
        }
        return in_array($optionValueStr, $selectedValues, true);
    }

    protected function shouldSelectSingleOption(null|string|array $currentValue, string|int $optionValue): bool
    {
        $currentValue = is_array($currentValue) ? null : $currentValue;

        if (($currentValue === null || $currentValue === '') && $optionValue === '') {
            return true;
        }
        if ($currentValue !== null && $currentValue !== '') {
            return (string) $currentValue === (string) $optionValue;
        }
        return false;
    }
}