<?php

declare(strict_types=1);
/**
 * @method assertFormattable(string $method)
 *
 * @property QueryResultFormatter $formatter
 */
trait QueryResultFormatTrait
{
    private QueryResultFormatter $formatter;

    public function asArray(): mixed
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return [];
        }
        return $this->formatter->asArray();
    }

    public function asClass(?string $entityClass = null): mixed
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return [];
        }
        return $this->formatter->asClass($entityClass);
    }

    // public function asClassWithRelations(?string $entityClass = null): mixed
    // {
    //     $this->initialize();
    //     if ($this->wasSkipped()) {
    //         return [];
    //     }
    //     return $this->formatter->asClass($entityClass);
    // }

    public function asColumn(int $columnIndex = 0): array
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return [];
        }
        return $this->formatter->asColumn($columnIndex);
    }

    public function asKeyPairs(): array
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return [];
        }
        return $this->formatter->asKeyPairs();
    }

    public function asObject(): mixed
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return [];
        }
        return $this->formatter->asObject();
    }

    public function asEntity(): mixed
    {
        $this->initialize();
        if ($this->wasSkipped()) {
            return null;
        }
        return $this->formatter->asClass();
    }
}