<?php

declare(strict_types=1);

namespace Lapis\Map;

use function implode;
use function rawurlencode;
use function Tempest\Intl\translate;

/** Links to open the place in the map apps, for directions on a phone. */
final class MapLinks
{
    /** Google Maps and Apple Maps always, OpenStreetMap when the coordinates are known. */
    public static function of(string $address, ?Coordinates $at, int $zoom): string
    {
        $query = rawurlencode('' === $address ? $at?->pair() ?? '' : $address);
        $ll = null === $at ? '' : "&ll={$at->pair()}";
        $links = [
            'Google Maps' => "https://www.google.com/maps/search/?api=1&query={$query}",
            'Apple Maps' => "https://maps.apple.com/?q={$query}{$ll}",
        ];

        if (null !== $at) {
            $lat = Coordinates::number($at->lat);
            $lon = Coordinates::number($at->lon);
            $links['OpenStreetMap'] = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lon}#map={$zoom}/{$lat}/{$lon}";
        }

        $html = [];

        foreach ($links as $app => $href) {
            $html[] = '<a href="' . Escape::html($href) . '" rel="noopener" target="_blank">' . Escape::html(translate('map.open_in', app: $app)) . '</a>';
        }

        return implode(' ', $html);
    }
}
