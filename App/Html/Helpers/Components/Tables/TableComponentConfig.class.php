<?php

declare(strict_types=1);
final class TableComponentConfig
{
    /** @param list<string> $tableWrapperClass */
    public function __construct(
        private string $tableWrapperTag = 'div',
        private array $tableWrapperClass = ['table-wrapper'],
        private null|string|AbstractHtmlComponent $header = null,
        private bool $withFlashRenderer = true,
    ) {
    }

    /** Appends table-specific classes on top of the shared base. */
    public function addTableWrapperClass(string ...$classes): self
    {
        $this->tableWrapperClass = [...$this->tableWrapperClass, ...$classes];
        return $this;
    }

    public function setHeader(null|string|AbstractHtmlComponent $header): self
    {
        $this->header = $header;
        return $this;
    }

    /** @return list<string> */
    public function getTableWrapperClass(): array
    {
        return $this->tableWrapperClass;
    }

    public function getTableWrapperTag(): string
    {
        return $this->tableWrapperTag;
    }

    public function getHeader(): null|string|AbstractHtmlComponent
    {
        return $this->header;
    }

    /**
     * @param array $tableWrapperClass
     *
     * @return TableComponentConfig
     */
    public function setTableWrapperClass(array $tableWrapperClass): TableComponentConfig
    {
        $this->tableWrapperClass = array_merge($this->tableWrapperClass, $tableWrapperClass);

        return $this;
    }

    public function withoutFlashRenderer(): self
    {
        $this->withFlashRenderer = false;
        return $this;
    }

    public function isWithFlashRenderer(): bool
    {
        return $this->withFlashRenderer;
    }

    public static function create(string $tableWrapperTag = 'div'): self
    {
        return new self(tableWrapperTag: $tableWrapperTag);
    }
}