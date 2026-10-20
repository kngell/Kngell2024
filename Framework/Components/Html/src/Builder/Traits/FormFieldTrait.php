<?php

declare(strict_types=1);

trait FormFieldTrait
{
    protected string $name;
    protected mixed $value;
    protected mixed $placeholder;
    protected string $accept;
    protected ?Presence $required;
    protected ?Presence $disabled;
    protected ?Presence $checked;
    protected mixed $defaultValue;
    protected string $htmlBlock;
    protected ?Presence $novalidate;
    protected bool $populateValue = true;
    protected bool $skipGenerate = false;
    protected bool $clearContent = false;

    public function getHtmlState(): HtmlFormState
    {
        return $this->ensureState();
    }

    public function setHtmlState(HtmlFormState $state): void
    {
        $this->htmlState = $state;
        // Keep BC arrays in sync (hidden, not public API)
        $this->formValues = $state->formValues;
        $this->formErrors = $state->formErrors;
    }

    public function name(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function value(mixed $value): static
    {
        $this->value = $value;
        return $this;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function placeholder(mixed $placeholder): static
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    public function shouldPopulate(bool $populateValue = true): static
    {
        $this->populateValue = $populateValue;
        return $this;
    }

    public function shoulSkipGenerate(bool $skipGenerate = true): static
    {
        $this->skipGenerate = $skipGenerate;
        return $this;
    }

    public function accept(string $accept): static
    {
        $this->accept = $accept;
        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->required = $required ? Presence::of('required') : null;
        return $this;
    }

    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled ? Presence::of('disabled') : null;
        return $this;
    }

    public function checked(bool $checked = true): static
    {
        $this->checked = $checked ? Presence::of('checked') : null;
        return $this;
    }

    public function defaultValue(mixed $defaultValue): static
    {
        $this->defaultValue = $defaultValue;
        return $this;
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    public function hasDefaultValue(): bool
    {
        return isset($this->defaultValue) && $this->defaultValue !== '';
    }

    public function formErrors(array $formErrors): static
    {
        $this->formErrors = $formErrors;
        $this->ensureState()->formErrors = $formErrors;
        return $this;
    }

    public function formValues(array $formValues): static
    {
        $this->formValues = $formValues;
        $this->ensureState()->formValues = $formValues;
        return $this;
    }

    public function hasErrorMessage(): bool
    {
        return !empty($this->errorMessage);
    }

    public function getErrorMessage(): string
    {
        return $this->errorMessage;
    }

    public function setNovalidate(bool $novalidate = true): static
    {
        $this->novalidate = $novalidate ? Presence::of('novalidate') : null;

        return $this;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return bool
     */
    public function canPopulateValue(): bool
    {
        return $this->populateValue;
    }

    /**
     * @return bool
     */
    public function isSkipGenerate(): bool
    {
        return $this->skipGenerate;
    }

    /**
     * @param bool $clearContent
     *
     * @return static
     */
    public function clearContent(bool $clearContent): static
    {
        $this->clearContent = $clearContent;
        return $this;
    }

    /**
     * @return bool
     */
    public function shouldClearContent(): bool
    {
        return $this->clearContent;
    }

    protected function ensureState(): HtmlFormState
    {
        if ($this->htmlState === null) {
            $this->htmlState = new HtmlFormState($this->formValues, $this->formErrors);
        }
        return $this->htmlState;
    }

    protected function inputValue(string $name, mixed $default = null): mixed
    {
        if (!isset($this->formValues) || !is_array($this->formValues)) {
            return $default;
        }
        if (str_contains($name, '.')) {
            return $this->getNestedValue($name, $default);
        }
        return array_key_exists($name, $this->formValues)
            ? $this->sanitizeFormValue($name)
            : $default;
    }
    // ── Form Helpers (now state-aware, hidden) ─────────────────────────

    private function currentFormValues(): array
    {
        if ($this->htmlState !== null) {
            return $this->htmlState->formValues;
        }
        return $this->formValues ?? [];
    }

    private function currentFormErrors(): array
    {
        if ($this->htmlState !== null) {
            return $this->htmlState->formErrors;
        }
        return $this->formErrors ?? [];
    }

    private function getNestedValue(string $path, mixed $default = null): mixed
    {
        $keys = explode('.', $path);
        $value = $this->currentFormValues();
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return $default;
            }
            $value = $value[$key];
        }
        return $value;
    }

    private function sanitizeFormValue(string $name): mixed
    {
        if (str_contains($name, 'password')) {
            return '';
        }
        $val = $this->htmlState->formValues[$name];
        if (is_string($val) && DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $val) !== false) {
            return (new DateTimeImmutable($val))->format('Y-m-d');
        }
        return $val;
    }

    private function isValidClass(string $type = ''): string
    {
        $values = $this->currentFormValues();
        if (
            isset($values[$this->name])
            && !str_contains($this->name, 'password')
            && $type !== 'submit'
        ) {
            return 'is-valid';
        }
        return '';
    }
}