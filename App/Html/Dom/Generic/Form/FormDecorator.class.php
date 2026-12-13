<?php

declare(strict_types=1);

class FormDecorator extends AbstractFormDecorator
{
    protected function getDisplayKey(): ?string
    {
        if ($this->formConfig === null) {
            return null;
        }
        return $this->formConfig->getDisplayKey();
    }

    #[Override]
    protected function getHeaderConfig(): ?AdminHeaderConfig
    {
        if (!isset($this->factory)) {
            return null;
        }
        return $this->factory->createAdminHeaderConfig();
    }

    protected function getFormConfig(): ?FormConfig
    {
        $this->ensureConfigured();
        return $this->formConfig ??= $this->factory->createFormConfig();
    }

    // ─── Internal ────────────────────────────────────────────

    private function ensureConfigured(): void
    {
        if (!isset($this->factory)) {
            throw new LogicException(sprintf(
                '%s used without configure(["factory" => ..., "adapter" => ...]).',
                static::class,
            ));
        }
    }
}