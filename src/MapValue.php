<?php

declare(strict_types=1);

namespace Lapis\Map;

use function is_array;
use function is_string;
use function trim;

/**
 * What a map block stores.
 *
 * @phpstan-type Value array{address: string, coordinates: string, zoom: string, provider: string}
 */
final class MapValue
{
    /**
     * An address or coordinates, else nothing (the template's default shows).
     * Runs after the fields' own cleaning, on every save and display.
     *
     * @return ?Value
     */
    public static function clean(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $address = self::text($value['address'] ?? null);
        $at = Coordinates::parse(self::text($value['coordinates'] ?? null));

        if ('' === $address && null === $at) {
            return null;
        }

        $zoom = self::text($value['zoom'] ?? null);
        $provider = self::text($value['provider'] ?? null);

        return [
            'address' => $address,
            'coordinates' => null === $at ? '' : $at->text(),
            'zoom' => '' === $zoom ? '15' : $zoom,
            'provider' => '' === $provider ? 'osm' : $provider,
        ];
    }

    /** A value as trimmed text ('' for anything else). */
    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
