<?php

declare(strict_types=1);

class SelectElement extends AbstractHtmlElement
{
    public function __construct()
    {
        parent::__construct();
        $this->tag = 'select';
    }

    public function option(string $key, mixed $content): static
    {
        $this->add(new SelectOption($key, $content));
        return $this;
    }

    protected function populateField(): void
    {
        $strErrors = '';

        if (isset($this->name) && $this->name !== '') {
            $strErrors = $this->inputErrors($this->name);

            if (!$this->canPopulateValue()) {
                $this->errorMessage = $strErrors;
                return;                 // ← the guard lives here, where it belongs
            }

            $this->value = $this->inputValue($this->name, $this->value ?? '');

            if (isset($this->children) && $this->hasChildren()) {
                $this->populateOptions($this->children, $this->value);
            }
        }

        $this->errorMessage = $strErrors;
    }

    private function populateOptions(CollectionInterface $children, mixed $value): void
    {
        $isArray = is_array($value);
        $valueStr = $isArray ? null : (string) $value;
        $valueArr = $isArray ? array_map('strval', $value) : [];

        foreach ($children as $child) {
            if ($child instanceof SelectOption) {
                $child->selected($this->optionMatches($child->getKey(), $value, $valueStr, $valueArr, $isArray));
            } elseif ($child->hasChildren()) {
                $this->populateOptions($child->children, $value);
            }
        }
    }

    private function optionMatches(
        string $key,
        mixed $value,
        ?string $valueStr,
        array $valueArr,
        bool $isArray,
    ): bool {
        if ($isArray) {
            // Multi-select: never auto-select the empty placeholder.
            if ($key === '') {
                return false;
            }
            return in_array($key, $valueArr, true);
        }

        // Single-select: empty placeholder is auto-selected only when
        // there is no value at all.
        if ($value === null || $value === '') {
            return $key === '';
        }

        return $valueStr === $key;
    }
}