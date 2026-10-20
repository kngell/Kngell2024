<?php

declare(strict_types=1);

abstract class AbstractSelectLikeHandler extends AbstractBaseFieldHandler implements FieldHandlerInterface
{
    /**
     * Raw options. Flat or grouped.
     *   flat:    ['a' => 'A', 'b' => 'B']
     *   grouped: ['Group 1' => ['a' => 'A'], 'Group 2' => ['b' => 'B']].
     */
    protected function getOptionData(array $field, AbstractForm $formInstance): array
    {
        return $field['options'] ?? [];
    }

    protected function isMultiSelectField(array $field): bool
    {
        return (isset($field['name']) && str_ends_with($field['name'], '[]'))
            || ($field['multiple'] ?? false)
            || ($field['attributes']['multiple'] ?? false);
    }

    protected function getSelectedValue(array $field, AbstractForm $formInstance): null|string|array
    {
        $formValues = $formInstance->getFormValues();

        if (array_key_exists($field['name'], $formValues)) {
            return $formValues[$field['name']];
        }

        if (array_key_exists('value', $field)) {
            $value = $field['value'];
            return $value === null ? null : (string) $value;
        }

        return null;
    }

    protected function getCurrentLabel(null|string|array $currentValue, array $field, AbstractForm $formInstance): ?string
    {
        if ($currentValue === null || $currentValue === '') {
            return null;
        }

        $options = $this->getOptionData($field, $formInstance);

        // Multi-select → join labels
        if (is_array($currentValue)) {
            $labels = [];
            foreach ($currentValue as $v) {
                $label = $this->findLabelInOptions((string) $v, $options);
                if ($label !== null) {
                    $labels[] = $label;
                }
            }
            return $labels === [] ? null : implode(', ', $labels);
        }

        return $this->findLabelInOptions((string) $currentValue, $options);
    }

    protected function findLabelInOptions(string $value, array $options): ?string
    {
        // Flat
        if (isset($options[$value]) && !is_array($options[$value])) {
            return (string) $options[$value];
        }

        // Grouped
        foreach ($options as $optValue => $optLabel) {
            if (is_array($optLabel)) {
                foreach ($optLabel as $k => $v) {
                    if ((string) $k === $value) {
                        return (string) $v;
                    }
                }
            } elseif ((string) $optValue === $value) {
                return (string) $optLabel;
            }
        }

        return null;
    }

    protected function hasValue(null|string|array $value, bool $populateValue = true): bool
    {
        if ($populateValue === false) {
            return false;
        }
        if (is_array($value)) {
            return $value !== [];
        }
        return $value !== null && $value !== '';
    }
}