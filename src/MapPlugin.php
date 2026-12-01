<?php

declare(strict_types=1);

namespace Lapis\Map;

use Lapis\Plugins\BlockType;
use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Lapis\Settings\Fields\Select;
use Lapis\Settings\Fields\Text;
use Override;

use function Tempest\Container\get;

/**
 * A map block, edited with fields:
 *
 *   <x-block type="map" name="map" />
 *   <x-block type="map" name="map" global>Our address…</x-block>
 */
final class MapPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'map';
    }

    /** Its name in `./lapis plugins`, and the group of its settings. */
    #[Override]
    public function title(): string
    {
        return 'Map';
    }

    /** The keys of Google Maps and Mapbox, and the map block type. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->settings([
            'map_google_key' => new Text('map.google_key', help: 'map.google_key_help'),
            'map_mapbox_token' => new Text('map.mapbox_token', help: 'map.mapbox_token_help'),
        ]);

        $lapis->blockType('map', new BlockType(
            label: 'map.title',
            fields: [
                'address' => new Text('map.address', help: 'map.address_help'),
                'coordinates' => new Text('map.coordinates', help: 'map.coordinates_help'),
                'zoom' => new Select(
                    'map.zoom',
                    [
                        '17' => 'map.zoom_building',
                        '15' => 'map.zoom_streets',
                        '13' => 'map.zoom_district',
                        '11' => 'map.zoom_city',
                    ],
                    default: '15',
                ),
                'provider' => new Select('map.provider', [
                    'osm' => 'OpenStreetMap',
                    'google' => 'Google Maps',
                    'mapbox' => 'Mapbox',
                ]),
            ],
            render: static fn (mixed $value): string => get(Map::class)->render($value),
            sanitize: MapValue::clean(...),
        ));
    }
}
