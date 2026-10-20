<?php

declare(strict_types=1);

class CustomSelectFieldHandler extends AbstractSelectHandler
{
    public function supports(string $fieldType): bool
    {
        return $fieldType === 'custom-select';
    }

    #[Override]
    protected function getSelectClasses(array $field): string
    {
        return 'input-field__custom-select';
    }

    #[Override]
    protected function createBaseSelect(array $field, FormBuilder $form, string $fieldId): ?AbstractHtmlComponent
    {
        $currentValue = $this->getSelectedValue($field, $this->currentForm);
        $currentLabel = $this->getCurrentLabel($currentValue, $field, $this->currentForm);
        $populateValue = $field['populate'] ?? true;
        $hasValue = $this->hasValue($currentValue, $populateValue);
        $isMulti = $this->isMultiSelectField($field);

        $button = $form->button('button')
            ->id($fieldId)
            ->class(...$this->getButtonClasses($field, $hasValue))
            ->attribute('data-field-name', $field['name'])
            ->attribute('data-has-value', $hasValue ? 'true' : 'false')
            ->attribute('data-multiple', $isMulti ? 'true' : 'false')
            ->attribute('aria-labelledby', $fieldId);

        if (!empty($field['required'])) {
            $button->attribute('aria-required', 'true');
        }
        if (!empty($field['disabled'])) {
            $button->attribute('disabled', 'disabled');
        }
        if (isset($field['attributes'])) {
            $button->custom($field['attributes']);
        }
        if (isset($field['style'])) {
            $button->style($field['style']);
        }

        $textSpan = $form->tag('span')
            ->class('text', $currentLabel === null ? 'placeholder' : '')
            ->content($currentLabel ?? ($field['placeholder'] ?? $field['label'] ?? 'Select option'))
            ->id($fieldId);

        if (($populateValue) === false) {
            $textSpan->clearContent(true);
        }

        return $button->add($textSpan);
    }

    /**
     * Replace the default <option> rendering with a JSON payload on the button.
     */
    #[Override]
    protected function addOptionsToSelect(
        AbstractHtmlComponent $select,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): void {
        $options = $this->getOptionData($field, $formInstance);
        $isMulti = $this->isMultiSelectField($field);
        $selected = $this->normalizeCurrentValue(
            $this->getSelectedValue($field, $formInstance),
            $isMulti,
        );

        $payload = $this->serializeOptions($options, $field, $selected, $isMulti);
        if (($field['jsonOptions'] ?? false) === true) {
            $select->attribute('data-options', json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
    }

    protected function serializeOptions(
        array $options,
        array $field,
        null|string|array $selected,
        bool $isMulti,
    ): array {
        $out = [];
        foreach ($options as $key => $value) {
            if (is_array($value)) {
                $children = [];
                foreach ($value as $k => $v) {
                    $children[] = $this->serializeLeaf($k, $v, $field, $selected, $isMulti);
                }
                $out[] = ['label' => (string) $key, 'options' => $children];
            } else {
                $out[] = $this->serializeLeaf($key, $value, $field, $selected, $isMulti);
            }
        }
        return $out;
    }

    protected function serializeLeaf(
        string|int $optionValue,
        mixed $label,
        array $field,
        null|string|array $selected,
        bool $isMulti,
    ): array {
        return [
            'value' => (string) $optionValue,
            'label' => (string) $label,
            'selected' => $this->shouldSelectOption($selected, $optionValue, $field),
            'disabled' => $this->isOptionDisabled($optionValue, $field),
        ];
    }

    protected function getButtonClasses(array $field, bool $hasValue): array
    {
        $classes = is_array($field['class'] ?? null) ? $field['class'] : [];
        $classes[] = $this->getSelectClasses($field);

        if ($hasValue) {
            $classes[] = 'has-value';
        }

        return $classes;
    }
}