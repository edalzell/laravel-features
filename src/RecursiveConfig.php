<?php

namespace Edalzell\Features;

class RecursiveConfig
{
    /**
     * Keyed arrays merge key by key; anything else, a list included, is replaced
     * whole by the override, so an app's list never keeps a default's extra items.
     *
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $overrides
     * @return array<array-key, mixed>
     */
    public static function merge(array $defaults, array $overrides): array
    {
        return array_replace(
            $defaults,
            collect($overrides)
                ->map(fn (mixed $value, int|string $key) => self::value($defaults[$key] ?? null, $value))
                ->all(),
        );
    }

    private static function isMap(mixed $value): bool
    {
        return is_array($value) && ! array_is_list($value);
    }

    private static function value(mixed $default, mixed $override): mixed
    {
        if (! self::isMap($default) || ! self::isMap($override)) {
            return $override;
        }

        return self::merge($default, $override);
    }
}
