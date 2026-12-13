<?php

namespace Edalzell\Features;

class RecursiveConfig
{
    /**
     * Merges the app's config over a feature's defaults. The app wins on every key it sets.
     * Where both sides have a keyed array (like `connections`), their keys are combined.
     * A list (like `['a.com', 'b.com']`) is never combined: the app's list replaces the feature's.
     *
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $overrides
     * @return array<array-key, mixed>
     */
    public static function merge(array $defaults, array $overrides): array
    {
        return collect($defaults)
            ->replace(collect($overrides)->map(
                fn (mixed $value, int|string $key) => self::value($defaults[$key] ?? null, $value),
            ))
            ->all();
    }

    /**
     * Whether the value is an array with named keys, rather than a list.
     */
    private static function isMap(mixed $value): bool
    {
        return is_array($value) && ! array_is_list($value);
    }

    /**
     * The value for one key: both sides merged if both are keyed arrays, otherwise the app's.
     */
    private static function value(mixed $default, mixed $override): mixed
    {
        if (! self::isMap($default) || ! self::isMap($override)) {
            return $override;
        }

        return self::merge($default, $override);
    }
}
