<?php

declare(strict_types=1);

class Collection implements CollectionInterface
{
    use CollectionTrait;

    /** @var array collection items */
    protected mixed $items = [];

    public function __construct(mixed $items = [])
    {
        $this->items = (array) $items;
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function addAll(array $parameters): self
    {
        foreach ($parameters as $key => $value) {
            $this->items[$key] = $value;
        }
        return $this;
    }

    public function add(mixed $item): self
    {
        $this->items[] = $item;
        return $this;
    }

    public function all(): array
    {
        return $this->items;
    }

    public function contains(string $key): bool
    {
        return in_array($key, $this->items);
    }

    public function has(mixed $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    public function getObjectWithValue(string $id, mixed $value): array
    {
        return array_values(
            array_filter($this->items, fn ($item) => $item->$id === $value),
        );
    }

    public function keys(): array
    {
        return array_keys($this->items);
    }

    public function shuffle(): static
    {
        $items = $this->items;
        shuffle($items);
        return new static($items);
    }

    public function map(callable $callback): static
    {
        $keys = array_keys($this->items);
        return new static(array_combine($keys, array_map($callback, $this->items, $keys)));
    }

    public function avg(): int|float|null
    {
        $size = $this->size();
        return $size > 0 ? array_sum($this->items) / $size : null;
    }

    // The interface declares sum(): static, so these return a one-item collection.
    // The value is wrapped explicitly: `new static(scalar)` relies on the (array) cast,
    // which would NOT wrap a value that is itself an array.
    public function sum(): static
    {
        return new static([array_sum($this->items)]);
    }

    public function min(): static
    {
        return new static($this->items === [] ? [] : [min($this->items)]);
    }

    public function max(): static
    {
        return new static($this->items === [] ? [] : [max($this->items)]);
    }

    public function range($from, $to): static
    {
        return new static(range($from, $to));
    }

    public function merge(mixed $items): static
    {
        return new static(array_merge($this->items, (array) $items));
    }

    public function mergeRecursive(mixed $items): static
    {
        return new static(array_merge_recursive($this->items, (array) $items));
    }

    public function pop(): mixed
    {
        return array_pop($this->items);
    }

    public function push(mixed ...$values): self
    {
        array_push($this->items, ...$values);
        return $this;
    }

    public function reverse(): static
    {
        return new static(array_reverse($this->items, true));
    }

    public function shift(): mixed
    {
        return array_shift($this->items);
    }

    public function slice(int $offset, ?int $length = null): static
    {
        return new static(array_slice($this->items, $offset, $length, true));
    }

    public function values(): static
    {
        return new static(array_values($this->items));
    }

    public function size(): int
    {
        return count($this->items);
    }

    public function remove(string|int $key): void
    {
        unset($this->items[$key]);
    }

    public function replace(mixed $newValues, mixed $oldValue): void
    {
        $key = $this->getKeyByValue($oldValue);
        $this->items[$key] = $newValues;
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function updateValue(mixed $oldValue, mixed $newValue): void
    {
        $key = array_search($oldValue, $this->items, true);
        if ($key === false) {
            throw new BaseException('This value does not exist!');
        }
        if (gettype($oldValue) !== gettype($newValue)) {
            throw new BaseException('Values are not the same type!');
        }
        $this->items[$key] = $newValue;
    }

    /** Throws if the value is not present. Check valueExists() first if unsure. */
    public function removeByValue(mixed $value): void
    {
        $this->remove($this->getKeyByValue($value));
    }

    public function getKeyByValue(mixed $value): int|string
    {
        $key = array_search($value, $this->items, true);
        if ($key === false) {
            throw new BaseException('Value not found in collection');
        }
        return $key;
    }

    public function unique(): static
    {
        return new static(array_unique($this->items));
    }

    public function diff(mixed $items): static
    {
        return new static(array_diff($this->items, (array) $items));
    }

    public function diffAssoc(mixed $items): static
    {
        return new static(array_diff_assoc($this->items, (array) $items));
    }

    public function diffAssocUsing(mixed $items, callable $callback): static
    {
        return new static(array_diff_uassoc($this->items, (array) $items, $callback));
    }

    public function diffKeys(mixed $items): static
    {
        return new static(array_diff_key($this->items, (array) $items));
    }

    public function diffKeysUsing(mixed $items, callable $callback): static
    {
        return new static(array_diff_ukey($this->items, (array) $items, $callback));
    }

    public function filter(?callable $callback = null): static
    {
        if ($callback) {
            return new static(array_filter($this->items, $callback, ARRAY_FILTER_USE_BOTH));
        }
        return new static(array_filter($this->items));
    }

    public function first(callable|null $callback = null, $default = null): mixed
    {
        foreach ($this->items as $key => $item) {
            if ($callback === null || $callback($item, $key)) {
                return $item;
            }
        }
        return $default instanceof Closure ? $default() : $default;
    }

    public function last(): mixed
    {
        $key = array_key_last($this->items);
        return $key === null ? null : $this->items[$key];
    }

    public function removeLast(): mixed
    {
        return array_pop($this->items);
    }

    public function toArray(): array
    {
        return $this->items;
    }

    public function offsetExists(mixed $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    public function valueExists(mixed $value, string $keyValue = ''): bool
    {
        if ($keyValue !== '' && is_object($value)) {
            foreach ($this->items as $val) {
                if (is_object($val) && property_exists($val, $keyValue)
                    && $val->$keyValue === $value->$keyValue) {
                    return true;
                }
            }
        }
        return array_search($value, $this->items, true) !== false;
    }

    public function offsetGet(mixed $key): mixed
    {
        return $this->items[$key] ?? null;
    }

    public function get(mixed $key): mixed
    {
        return $this->offsetGet($key);
    }

    public function getWithDefault(string $key, mixed $defaultValue): mixed
    {
        return $this->offsetGet($key) ?? $defaultValue;
    }

    public function offsetSet(mixed $key, mixed $value): void
    {
        if ($key === null) {
            $this->items[] = $value;
        } else {
            $this->items[$key] = $value;
        }
    }

    public function offsetUnset(mixed $key): void
    {
        unset($this->items[$key]);
    }

    final public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    final public function count(): int
    {
        return $this->size();
    }

    public function flat(array $array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $result = array_merge($result, $this->flat($value));
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }
}