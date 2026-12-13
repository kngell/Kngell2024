<?php

declare(strict_types=1);

abstract class AbstractQueryBuilder
{
    protected ?SqlComponent $queryComponent = null;
    protected array $executedComponents = [];
    protected ?string $methodEntry = null;
    protected bool $isBulkQuery = false;
    protected ?SqlStatement $statementContext = null;
    private int $componentCounter = 0;

    public function __construct(protected EntityManagerInterface $em)
    {
    }

    public function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    // Read-only getters return empty values when no query exists; callers decide
    // what "no query" means (see hasQuery()).
    public function getParameters(): array
    {
        return $this->getQueryComponent()?->getParameters() ?? [];
    }

    public function getTableAlias(): array
    {
        return $this->getQueryComponent()?->getTableAlias() ?? [];
    }

    public function getLogicalToPhysicalMap(): array
    {
        return $this->getQueryComponent()?->getLogicalToPhysicalMap() ?? [];
    }

    /**
     * rawSql is always the exact built SQL and parameters are always separate.
     *
     * @param bool $interpolate Also return a display-only copy with values substituted in
     * @param bool $pretty      Line-break that display copy at major keywords
     */
    public function debugSql(bool $interpolate = false, bool $pretty = false): SqlDebugInfo
    {
        return $this->requireQueryComponent()->debugSql($interpolate, $pretty);
    }

    public function getAliasCheck(): array
    {
        return $this->getQueryComponent()?->getAliasCheck() ?? [];
    }

    /**
     * Reset the root component's state. The registered components are kept (original behavior),
     * so getters keep working after a reset.
     */
    public function reset(): void
    {
        $this->getQueryComponent()?->resetState();
    }

    public function getTables(): array
    {
        return $this->getQueryComponent()?->getTables() ?? [];
    }

    public function getHydrationData(): array
    {
        $component = $this->getQueryComponent();

        return [
            'parameters' => $component?->getParameters() ?? [],
            'tableAlias' => $component?->getTableAlias() ?? [],
            'aliasCheck' => $component?->getAliasCheck() ?? [],
            'logicalToPhysicalMap' => $component?->getLogicalToPhysicalMap() ?? [],
            'tables' => $component?->getTables() ?? [],
        ];
    }

    public function getStatement(): ?SqlStatement
    {
        return $this->getQueryComponent()?->getStatement();
    }

    public function hasQuery(): bool
    {
        $component = $this->getQueryComponent();
        if ($component === null || $this->shouldSkip($component)) {
            return false;
        }

        return $component->getQuery() !== '';
    }

    /**
     * True when a query component exists but was deliberately skipped
     * (an update with no SET content, i.e. nothing changed).
     * Note: when no component was started at all, this is false, so check hasQuery() too.
     */
    public function isSkipped(): bool
    {
        $component = $this->getQueryComponent();
        return $component !== null && $this->shouldSkip($component);
    }

    public function getQuery(): string
    {
        return $this->getQueryComponent()?->getQuery() ?? '';
    }

    public function setQuery(string $sql): SqlComponent
    {
        return $this->requireQueryComponent()->setQuery($sql);
    }

    public function getQueryComponent(): ?SqlComponent
    {
        return $this->queryComponent ??= $this->findRootComponent();
    }

    /**
     * @param string $type A class or interface name, or (legacy) a fragment of a class name
     */
    public function getComponentByType(string $type): ?SqlComponent
    {
        $isType = class_exists($type) || interface_exists($type);

        foreach ($this->executedComponents as $component) {
            if ($isType ? $component instanceof $type : str_contains($component::class, $type)) {
                return $component;
            }
        }
        return null;
    }

    public function getAllComponents(): array
    {
        return $this->executedComponents;
    }

    protected function registerComponent(SqlComponent $component, string $method): void
    {
        $uniqueKey = $method . '_' . $this->componentCounter++;
        $this->executedComponents[$uniqueKey] = $component;
        $this->queryComponent = null;

        $this->methodEntry ??= $uniqueKey;
    }

    protected function requireQueryComponent(): SqlComponent
    {
        return $this->getQueryComponent()
            ?? throw new LogicException('No query has been started on this builder yet.');
    }

    /**
     * The root is the most recently registered component without a parent.
     */
    private function findRootComponent(): ?SqlComponent
    {
        if ($this->executedComponents === []) {
            return null;
        }

        $roots = array_filter(
            $this->executedComponents,
            static fn (SqlComponent $component) => $component->getParent() === null,
        );

        $source = $roots !== [] ? $roots : $this->executedComponents;

        return $source[array_key_last($source)];
    }

    private function shouldSkip(SqlComponent $component): bool
    {
        $state = $component->getState();
        return $state->isUpdate && !$state->hasSetContent;
    }
}