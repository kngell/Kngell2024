<?php

declare(strict_types=1);

class RadioType extends AbstractInput
{
    protected const string TYPE = 'radio';

    protected function populateField(): void
    {
        $strErrors = '';
        if (isset($this->name) && $this->name !== '') {
            $strErrors = $this->inputErrors($this->name);
        }
        $this->errorMessage = $strErrors;

        $submittedValue = $this->inputValue($this->name, $this->defaultValue ?? '');
        $radioValue = $this->value ?? '';

        if ($radioValue !== '' && strtolower((string) $radioValue) === strtolower((string) $submittedValue)) {
            $this->checked(true);
        }
    }
}