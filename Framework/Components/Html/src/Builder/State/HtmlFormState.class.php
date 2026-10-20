<?php

declare(strict_types=1);

/**
 * Mirrors QueryState pattern for HTML forms - hidden state container.
 * Holds formValues/formErrors/files as shared mutable reference so
 * children see updates without per-generate walk.
 */
final class HtmlFormState
{
    public function __construct(
        public array $formValues = [],
        public array $formErrors = [],
        public array $files = [],
    ) {
    }

    public function withFormValues(array $formValues): self
    {
        $new = clone $this;
        $new->formValues = $formValues;
        return $new;
    }

    public function withFormErrors(array $formErrors): self
    {
        $new = clone $this;
        $new->formErrors = $formErrors;
        return $new;
    }

    public function withFiles(array $files): self
    {
        $new = clone $this;
        $new->files = $files;
        return $new;
    }

    public function merge(self $other): self
    {
        return new self(
            formValues: array_merge($this->formValues, $other->formValues),
            formErrors: array_merge($this->formErrors, $other->formErrors),
            files: array_merge($this->files, $other->files),
        );
    }

    public function isEmpty(): bool
    {
        return $this->formValues === [] && $this->formErrors === [];
    }
}
