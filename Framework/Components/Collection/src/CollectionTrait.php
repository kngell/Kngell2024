<?php

declare(strict_types=1);

trait CollectionTrait
{
    /** @var array - support collection methods */
    protected static array $proxies = [
        'all',
        'avg',
        'sum',
        'median',
        'size',
        'flat',
        'map',
        'filter',
        'diff',
        'min',
        'max',
        'range',
        'sort',
        'unique',
        'keys',
        'values',
        'remove',
        'get',
        'has',
        'walk',
        'slice',
        'pluck',
        'add',
        'pop',
        'shift',
        'empty',
        'count',
    ];

    public function __get(string $key)
    {
        // strict comparison: a non-string $key must never loosely match a proxy name
        if (!in_array($key, self::$proxies, true)) {
            throw new BaseException("Property [{$key}] does not exist on this collection instance.");
        }

        return new CollectionProxy($this, $key);
    }

    /**
     * add a method to the array of proxies.
     */
    public function proxy(string $method): void
    {
        static::$proxies[] = $method;
    }

    /**
     * Cast $items.
     */
    public function arrayableItems(mixed $items): array
    {
        return (array) $items;
    }

    /**
     * Return a instance of the collection object.
     */
    public function collect(): Collection
    {
        return new Collection($this->all());
    }

    /**
     * Get the collection items as a plain array, converting nested objects that expose toArray().
     * (Previously returned a Collection from an `: array` method and the callback returned nothing.).
     */
    public function toArrays(): array
    {
        return array_map(
            static fn ($value) => is_object($value) && method_exists($value, 'toArray')
                ? $value->toArray()
                : $value,
            $this->all(),
        );
    }

    /**
     * Return the default value of the given value.
     */
    public function value(mixed $value, mixed ...$args)
    {
        return $value instanceof Closure ? $value(...$args) : $value;
    }

    /**
     * NOTE: Collection::first() overrides this one, so it is only used by other classes
     * that use this trait without defining first() themselves.
     */
    public function first(array $array, ?callable $callback = null, $default = null)
    {
        if (is_null($callback)) {
            if (empty($array)) {
                return $this->value($default);
            }

            foreach ($array as $item) {
                return $item;
            }
        }

        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }

        return $this->value($default);
    }

    /**
     * Filter the array using the given callback.
     */
    public function where(array $input, callable $callback): mixed
    {
        return array_filter($input, $callback, ARRAY_FILTER_USE_BOTH);
    }

    public function flatten()
    {
    }

    public function flattenRecursively()
    {
    }

    /**
     * Checks whether the input array is of an associative array type.
     */
    public static function isAssoc(array $inputArray)
    {
        $keys = array_keys($inputArray);

        return array_keys($keys) !== $keys;
    }
}