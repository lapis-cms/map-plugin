<?php

declare(strict_types=1);

namespace Lapis\Map;

use function number_format;
use function preg_match;
use function rtrim;

/** A place on the map: latitude and longitude in degrees. */
final readonly class Coordinates
{
    /** Latitude (-90 to 90) and longitude (-180 to 180). */
    public function __construct(
        public float $lat,
        public float $lon,
    ) {}

    /** "47.4979, 19.0402" (or with a space, or "47.4979 19.0402") in range, else null. */
    public static function parse(string $text): ?self
    {
        $m = [];
        $matched = preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $text, $m);

        if (1 !== $matched) {
            return null;
        }

        /** @var array{1: numeric-string, 2: numeric-string} $m the pattern matched both numbers */
        $lat = (float) $m[1];
        $lon = (float) $m[2];

        return $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180 ? new self($lat, $lon) : null;
    }

    /** "47.4979,19.0402", as map addresses want it. */
    public function pair(): string
    {
        return self::number($this->lat) . ',' . self::number($this->lon);
    }

    /** "47.4979, 19.0402", as the field shows it. */
    public function text(): string
    {
        return self::number($this->lat) . ', ' . self::number($this->lon);
    }

    /** A number with at most 6 decimals (about 10 cm), without trailing zeros. */
    public static function number(float $number): string
    {
        return rtrim(rtrim(number_format($number, decimals: 6, decimal_separator: '.', thousands_separator: ''), characters: '0'), characters: '.');
    }
}
