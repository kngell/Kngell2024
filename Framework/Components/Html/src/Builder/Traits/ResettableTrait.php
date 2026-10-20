<?php

declare(strict_types=1);

trait ResettableTrait
{
    /**
     * Reset one or more properties.
     *
     * - Called with no value (or sentinel) → unset() the property so isset() === false.
     * - Called with a value → assign the (type-checked) value.
     *
     * @param string|array<string> $properties One property or a list
     * @param mixed                $value      Value to set, or self::RESET to unset
     */
    public const RESET = Reset::Unset;

    public function resetProperty(string|array $properties, mixed $value = self::RESET): static
    {
        foreach ((array) $properties as $property) {
            $this->applyReset($property, $value);
        }

        return $this;
    }

    public function unsetProperty(string|array $properties): static
    {
        return $this->resetProperty($properties, self::RESET);
    }

    private function applyReset(string $property, mixed $value): void
    {
        if (!property_exists($this, $property)) {
            throw new InvalidArgumentException(
                sprintf('Property "%s" does not exist on %s', $property, static::class),
            );
        }

        // Sentinel → fully unset (isset() returns false afterwards)
        if ($value === self::RESET) {
            unset($this->{$property});
            return;
        }

        $this->assertTypeMatches($property, $value);
        $this->{$property} = $value;
    }

    /**
     * Light type check so we fail fast with a clear message instead of
     * a cryptic TypeError deep in the call stack.
     */
    private function assertTypeMatches(string $property, mixed $value): void
    {
        $type = (new ReflectionProperty($this, $property))->getType();

        if ($type === null) {
            return; // untyped property, anything goes
        }

        if (!$this->valueMatchesType($type, $value)) {
            throw new InvalidArgumentException(sprintf(
                'Invalid value for property "%s" on %s: expected %s, got %s',
                $property,
                static::class,
                (string) $type,
                get_debug_type($value),
            ));
        }
    }

    private function valueMatchesType(ReflectionType $type, mixed $value): bool
    {
        if ($type instanceof ReflectionNamedType) {
            return $this->matchesNamedType($type, $value);
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $inner) {
                if ($inner instanceof ReflectionNamedType && $this->matchesNamedType($inner, $value)) {
                    return true;
                }
            }
            return false;
        }

        // Intersection types — fall back to letting PHP enforce.
        return true;
    }

    private function matchesNamedType(ReflectionNamedType $type, mixed $value): bool
    {
        $name = $type->getName();

        if ($value === null) {
            return $type->allowsNull();
        }

        return match ($name) {
            'mixed' => true,
            'int' => is_int($value),
            'float' => is_float($value) || is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'array' => is_array($value),
            'object' => is_object($value),
            'iterable' => is_iterable($value),
            'callable' => is_callable($value),
            'null' => false,
            default => $value instanceof $name, // class / interface
        };
    }
}