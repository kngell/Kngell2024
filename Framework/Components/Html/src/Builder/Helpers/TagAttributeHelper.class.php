<?php

declare(strict_types=1);

/**
 * HTML Tag Attribute Helper.
 *
 * Serializes a single attribute (key + value) into its HTML string form,
 * and also serializes buckets of attributes (custom, aria) into multiple
 * attribute strings.
 *
 * Value shapes handled per attribute:
 *   - scalar (string|int)             → key="value"
 *   - bool                            → bare key (whitelist) or key="true"/"false"
 *   - Presence                        → bare key (explicit)
 *   - null                            → omitted
 *   - list array                      → flattened + joined by separator
 *   - assoc array (map)               → k: v pairs, joined by separator
 *   - bucket key (custom, aria)       → each entry is its own attribute
 *
 * The KEY decides the category (custom/aria = bucket, style = map,
 * everything else = scalar/list). The VALUE's shape is validated against
 * the category's expectation.
 */
final readonly class TagAttributeHelper
{
    /**
     * HTML boolean attributes: `true` → bare attribute, `false` → omitted.
     * Any boolean for a key NOT in this list is serialized as
     * key="true" / key="false" (e.g. data-has-value="false").
     */
    private const array BOOL_ATTRS = [
        'allowfullscreen', 'async', 'autofocus', 'autoplay', 'checked',
        'controls', 'default', 'defer', 'disabled', 'formnovalidate',
        'hidden', 'inert', 'ismap', 'itemscope', 'loop', 'multiple',
        'muted', 'nomodule', 'novalidate', 'open', 'playsinline',
        'readonly', 'required', 'reversed', 'selected',
    ];

    /**
     * Separator used when joining the elements of a LIST-valued attribute.
     * Falls back to ' ' for keys not listed here.
     */
    private const array LIST_SEPARATORS = [
        'class' => ' ',
        'data-tags' => ',',
    ];

    /**
     * Keys whose value is a bucket of attributes (each entry becomes its
     * own attribute on the element).
     */
    private const array BUCKET_KEYS = ['custom', 'aria'];

    /**
     * Keys whose value is a key/value map rather than a flat list.
     */
    private const array MAP_KEYS = ['style'];

    /**
     * Per-key map formats: how to glue key to value, and pairs to each other.
     * Defaults: pair = ': ', sep = '; '.
     */
    private const array MAP_PAIR_GLUES = ['style' => ': '];
    private const array MAP_SEPARATORS = ['style' => '; '];

    private function __construct()
    {
        // Prevent instantiation
    }

    // ────────────────────────────────────────────────────────────────
    //  Public entry points
    // ────────────────────────────────────────────────────────────────

    public static function build(
        string $key,
        string|array|bool|int|null|Presence $value,
        bool $kebab = true,
    ): string {
        // 1. Null → no attribute
        if ($value === null) {
            return '';
        }
        // 2. Bucket keys: value must be an associative array of attributes
        if (self::isBucketKey($key)) {
            if (!is_array($value)) {
                throw new LogicException(sprintf(
                    'Attribute bucket "%s" must be an array, got %s.',
                    $key,
                    get_debug_type($value),
                ));
            }
            if (array_is_list($value)) {
                throw new LogicException(sprintf(
                    'Attribute bucket "%s" must be an associative array of '
                    . 'attribute name => value, got a sequential list.',
                    $key,
                ));
            }
            return self::buildBucket($value, $kebab);
        }

        // 3. Scalar-like value → single attribute
        if ($value instanceof Presence) {
            return ' ' . self::formatKey($key, $kebab);
        }
        if (is_bool($value)) {
            return self::buildBoolean($key, $value, $kebab);
        }
        if (!is_array($value)) {
            return self::buildScalarAttribute($key, $value, $kebab);
        }

        // 4. Array value: dispatch by KEY first
        if (self::isMapKey($key)) {
            if (array_is_list($value)) {
                // A map key given a list value. The list shape is preserved
                // because it's not destructive — it just means the caller
                // collapsed the map. Rendering as a list is the least
                // surprising fallback.
                return self::buildListAttribute($key, $value, $kebab);
            }
            return self::buildMapAttribute($key, $value, $kebab);
        }

        // Default: list-shaped attribute (class, data-tags, ...)
        if (!array_is_list($value)) {
            // An assoc array was given for a key that expects a list.
            // This is almost always a caller bug (they meant a list), but
            // rendering as a map keeps the intent visible instead of
            // silently mangling the values.
            return self::buildMapAttribute($key, $value, $kebab);
        }
        return self::buildListAttribute($key, $value, $kebab);
    }

    public static function buildCustom(array $attrs, bool $kebab = true): string
    {
        return self::buildBucket($attrs, $kebab);
    }

    // ────────────────────────────────────────────────────────────────
    //  Category predicates
    // ────────────────────────────────────────────────────────────────

    private static function isBucketKey(string $key): bool
    {
        return in_array($key, self::BUCKET_KEYS, true);
    }

    private static function isMapKey(string $key): bool
    {
        return in_array($key, self::MAP_KEYS, true);
    }

    private static function isBoolAttr(string $key): bool
    {
        return in_array(strtolower($key), self::BOOL_ATTRS, true);
    }

    // ────────────────────────────────────────────────────────────────
    //  Builders
    // ────────────────────────────────────────────────────────────────

    /**
     * Expand a bucket (custom, aria) into individual attribute strings.
     * Each entry is dispatched through build() so booleans, Presence,
     * nested lists and maps all work uniformly.
     */
    private static function buildBucket(array $attrs, bool $kebab): string
    {
        $str = '';
        foreach ($attrs as $key => $attr) {
            $str .= self::build((string) $key, $attr, $kebab);
        }
        return $str;
    }

    private static function buildScalarAttribute(string $key, mixed $value, bool $kebab): string
    {
        if ($value === '' || $value === false) {
            return '';
        }

        $key = self::formatKey($key, $kebab);

        return ' ' . $key . '="' . $value . '"';
    }

    private static function buildBoolean(string $key, bool $value, bool $kebab): string
    {
        if (self::isBoolAttr($key)) {
            return $value ? ' ' . self::formatKey($key, $kebab) : '';
        }
        return ' ' . self::formatKey($key, $kebab)
             . '="' . ($value ? 'true' : 'false') . '"';
    }

    /**
     * List-valued attribute (class, data-tags, ...): flatten any nesting,
     * drop empty values, join with the key's separator.
     */
    private static function buildListAttribute(string $key, array $values, bool $kebab): string
    {
        self::assertValidListValue($key, $values);

        $flattened = ArrayUtils::flatten($values);

        $filtered = [];
        foreach ($flattened as $v) {
            if ($v === null || $v === '' || $v === false) {
                continue;
            }
            if ($v instanceof Presence) {
                throw new LogicException(sprintf(
                    'Presence marker cannot appear inside list attribute "%s".',
                    $key,
                ));
            }
            if (is_object($v)) {
                throw new LogicException(sprintf(
                    'Cannot serialize object of class %s in attribute "%s".',
                    $v::class,
                    $key,
                ));
            }
            $filtered[] = $v;
        }

        if (empty($filtered)) {
            return '';
        }

        $formattedKey = self::formatKey($key, $kebab);
        $separator = self::LIST_SEPARATORS[$formattedKey] ?? ' ';

        return ' ' . $formattedKey . "='" . trim(implode($separator, $filtered)) . "'";
    }

    /**
     * Map-valued attribute (style, ...): each entry is `property: value`,
     * pairs joined by the key's separator.
     */
    private static function buildMapAttribute(string $key, array $map, bool $kebab): string
    {
        $pairGlue = self::MAP_PAIR_GLUES[$key] ?? ': ';
        $sepGlue = self::MAP_SEPARATORS[$key] ?? '; ';

        $parts = [];
        foreach ($map as $k => $v) {
            if ($v === null || $v === '' || $v === false) {
                continue;
            }
            if (is_object($v) || is_array($v)) {
                throw new LogicException(sprintf(
                    'Map attribute "%s" cannot contain non-scalar value at key "%s".',
                    $key,
                    (string) $k,
                ));
            }
            $formatted = $kebab
                ? StringUtils::camelCaseToKebabCase((string) $k)
                : (string) $k;
            $parts[] = $formatted . $pairGlue . $v;
        }

        if (empty($parts)) {
            return '';
        }

        $formattedKey = self::formatKey($key, $kebab);

        return ' ' . $formattedKey . "='" . trim(implode($sepGlue, $parts)) . "'";
    }

    // ────────────────────────────────────────────────────────────────
    //  Validation & formatting
    // ────────────────────────────────────────────────────────────────

    /**
     * Ensure a list-shaped attribute's flattened contents contain no
     * Presence or object values, which cannot be joined into a string.
     */
    private static function assertValidListValue(string $attributeName, array $value): void
    {
        foreach (ArrayUtils::flatten($value) as $v) {
            if ($v instanceof Presence) {
                throw new LogicException(sprintf(
                    'Presence marker cannot be an element of a sequential '
                    . 'attribute list (attribute "%s"). Presence must be the '
                    . 'value of an associative key.',
                    $attributeName,
                ));
            }
            if (is_object($v)) {
                throw new LogicException(sprintf(
                    'Cannot serialize object of class %s as part of attribute "%s".',
                    $v::class,
                    $attributeName,
                ));
            }
        }
    }

    private static function formatKey(string $key, bool $kebab): string
    {
        // data-* and aria-* are already hyphenated; do not run through
        // camelCase → kebab conversion, which could reformat them.
        if (str_starts_with($key, 'data-') || str_starts_with($key, 'aria-')) {
            return $key;
        }

        // Special bucket / category names that are not HTML attributes.
        if (in_array($key, ['aria', 'data', 'custom', 'style', 'class'], true)) {
            return $key;
        }

        return $kebab ? StringUtils::camelCaseToKebabCase($key) : $key;
    }
}