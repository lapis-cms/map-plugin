<?php

declare(strict_types=1);

namespace Lapis\Map;

use SensitiveParameter;

use function implode;
use function rawurlencode;
use function Tempest\Intl\translate;

/** The embedded map of each provider. */
final class Embed
{
    /**
     * Google Maps, by address or coordinates: with a key through Google's Maps
     * Embed API, without one the classic embed address.
     */
    public static function google(#[SensitiveParameter] string $key, string $address, ?Coordinates $at, int $zoom): ?string
    {
        $query = '' === $address ? $at?->pair() : $address;

        if (null === $query) {
            return null;
        }

        $src = '' === $key
            ? 'https://maps.google.com/maps?q=' . rawurlencode($query) . "&z={$zoom}&output=embed"
            : 'https://www.google.com/maps/embed/v1/place?key=' . rawurlencode($key) . '&q=' . rawurlencode($query) . "&zoom={$zoom}";

        return self::iframe($src, $address);
    }

    /** OpenStreetMap with a marker, showing about what the zoom level would in a 16:9 frame 700 pixels wide. */
    public static function osm(Coordinates $at, int $zoom, string $address): string
    {
        $width = (360 / (2 ** $zoom)) * 2.7;
        $height = ($width * 9) / 16;
        $bbox = implode(',', [
            Coordinates::number($at->lon - ($width / 2)),
            Coordinates::number($at->lat - ($height / 2)),
            Coordinates::number($at->lon + ($width / 2)),
            Coordinates::number($at->lat + ($height / 2)),
        ]);

        return self::iframe("https://www.openstreetmap.org/export/embed.html?bbox={$bbox}&layer=mapnik&marker={$at->pair()}", $address);
    }

    /** A Mapbox picture with a pin (Static Images API): no Mapbox JavaScript on the page. Null without a token. */
    public static function mapbox(#[SensitiveParameter] string $token, Coordinates $at, int $zoom, string $address): ?string
    {
        if ('' === $token) {
            return null;
        }

        $point = Coordinates::number($at->lon) . ',' . Coordinates::number($at->lat);
        $src = "https://api.mapbox.com/styles/v1/mapbox/streets-v12/static/pin-l({$point})/{$point},{$zoom}/1280x720@2x?access_token=" . rawurlencode($token);
        $alt = '' === $address ? translate('map.title') : $address;

        return '<img src="' . Escape::html($src) . '" alt="' . Escape::html($alt) . '" width="1280" height="720" loading="lazy">';
    }

    /** An iframe of the map, titled with its address. */
    private static function iframe(string $src, string $address): string
    {
        $title = '' === $address ? translate('map.title') : translate('map.of', address: $address);

        return '<iframe src="' . Escape::html($src) . '" title="' . Escape::html($title) . '" loading="lazy" allowfullscreen></iframe>';
    }
}
