<?php

declare(strict_types=1);

/**
 * Provides `getOptions()` for building a `[value => label]` select list from an enum.
 *
 * Intended for use only within enums (backed or pure). PHP does not let a trait
 * declare that it may only be used inside an enum, so these annotations exist
 * purely to inform IDEs and static analyzers (PHPStorm, PHPStan, Psalm) about the
 * members that enums provide natively, which this trait relies on but doesn't declare.
 *
 * @property-read string $name
 *     Native enum case name, provided by PHP for every enum case.
 * @property-read int|string $value
 *     Native backed-enum value, provided by PHP only for backed enums.
 *     Accessing this on a pure enum is a static-analysis error by design.
 *
 * @method static list<static> cases()
 *     Native enum method, provided by PHP for every enum (backed or pure).
 */
trait EnumOptionsTrait
{
    /**
     * Fallback source of values for non-native or dynamically declared cases.
     *
     * @return list<string>
     */
    abstract public static function getAllValues(): array;

    /**
     * Human-readable label derived from the case name.
     */
    private function getLabel(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->name)));
    }

    /**
     * Build a `[value => label]` map suitable for <select> options,
     * with a leading blank option.
     *
     * @return array<string, string>
     */
    public static function getOptions(): array
    {
        $options = ['' => ''];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function getOptionsWithoutEmpty(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    public static function values(): array
    {
        return array_column(static::cases(), 'value');
    }

    /**
     * Get all enum cases with their labels.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function getCasesWithLabels(): array
    {
        $result = [];
        foreach (static::cases() as $case) {
            $result[] = [
                'value' => $case->value,
                'label' => $case->getLabel(),
            ];
        }
        return $result;
    }
}