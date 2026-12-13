<?php

namespace Edalzell\Features;

use Illuminate\Support\Collection;

class ArrayMerge
{
    /**
     * Merges the overrides over the base. The overrides win on every key they set.
     * Where both sides have a keyed array (like `connections`), their keys are combined.
     * A list (like `['a.com', 'b.com']`) is never combined: the override's list replaces the base's.
     *
     * @param  array<array-key, mixed>  $base
     * @param  array<array-key, mixed>  $overrides
     * @return array<array-key, mixed>
     */
    public static function deep(array $base, array $overrides): array
    {
        return collect($base)->replace(self::merged($base, $overrides))->all();
    }

    /**
     * Whether the value is an array with named keys, rather than a list.
     */
    private static function isMap(mixed $value): bool
    {
        return is_array($value) && ! array_is_list($value);
    }

    /**
     * The overrides, each merged with the base's value under the same key.
     *
     * @param  array<array-key, mixed>  $base
     * @param  array<array-key, mixed>  $overrides
     * @return Collection<array-key, mixed>
     */
    private static function merged(array $base, array $overrides): Collection
    {
        return collect($overrides)
            ->map(fn (mixed $value, int|string $key) => self::value($base[$key] ?? null, $value));
    }

    /**
     * The value for one key: both sides merged if both are keyed arrays, otherwise the override.
     */
    private static function value(mixed $base, mixed $override): mixed
    {
        if (! self::isMap($base) || ! self::isMap($override)) {
            return $override;
        }

        return self::deep($base, $override);
    }
}
