<?php

declare(strict_types=1);

use Lapis\Content\BlockRepository;
use Lapis\Map\Coordinates;
use Lapis\Map\Map;
use Lapis\Map\MapValue;
use Lapis\Plugins\PluginRegistry;
use Lapis\Settings\Settings;

$budapest = ['address' => 'Deák Ferenc tér 1, Budapest', 'coordinates' => '47.4979, 19.0402', 'zoom' => '15'];

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('map');
});

it('reads coordinates and refuses what is out of range', function (string $text, ?array $at) {
    $parsed = Coordinates::parse($text);

    expect(null === $parsed ? null : [$parsed->lat, $parsed->lon])->toBe($at);
})->with([
    ['47.4979, 19.0402', [47.4979, 19.0402]],
    [' -33.8688 151.2093 ', [-33.8688, 151.2093]],
    ['47.4979;19.0402', [47.4979, 19.0402]],
    ['91, 19', null],
    ['47, 181', null],
    ['Budapest', null],
    ['', null],
]);

it('stores nothing without an address or coordinates', function () {
    expect(MapValue::clean(['address' => '', 'coordinates' => 'nonsense', 'zoom' => '15', 'provider' => 'osm']))
        ->toBeNull()
        ->and(MapValue::clean('junk'))
        ->toBeNull()
        ->and(MapValue::clean(['coordinates' => '47.4979 19.0402']))
        ->toBe(['address' => '', 'coordinates' => '47.4979, 19.0402', 'zoom' => '15', 'provider' => 'osm']);
});

it('embeds OpenStreetMap with a marker, and links to the map apps', function () use ($budapest) {
    $html = $this->renderBlock('map', [...$budapest, 'provider' => 'osm']);

    expect($html)
        ->toContain(
            '<iframe src="https://www.openstreetmap.org/export/embed.html?bbox=19.025368,47.489557,19.055032,47.506243&amp;layer=mapnik&amp;marker=47.4979,19.0402" title="Map: Deák Ferenc tér 1, Budapest" loading="lazy" allowfullscreen></iframe>',
        )
        ->toContain('<p class="lapis-map-address">Deák Ferenc tér 1, Budapest</p>')
        ->toContain('href="https://www.google.com/maps/search/?api=1&amp;query=De%C3%A1k%20Ferenc%20t%C3%A9r%201%2C%20Budapest"')
        ->toContain('href="https://maps.apple.com/?q=De%C3%A1k%20Ferenc%20t%C3%A9r%201%2C%20Budapest&amp;ll=47.4979,19.0402"')
        ->toContain('href="https://www.openstreetmap.org/?mlat=47.4979&amp;mlon=19.0402#map=15/47.4979/19.0402"')
        ->toContain('>Open in Apple Maps</a>');
});

it('embeds Google Maps by address, with the Embed API once there is a key', function () {
    expect($this->renderBlock('map', ['address' => 'Andrássy út 22, Budapest', 'provider' => 'google']))
        ->toContain('src="https://maps.google.com/maps?q=Andr%C3%A1ssy%20%C3%BAt%2022%2C%20Budapest&amp;z=15&amp;output=embed"')
        ->not->toContain('OpenStreetMap');

    $this->settings(['map_google_key' => 'AIza-test']);

    expect($this->renderBlock('map', ['address' => 'Andrássy út 22, Budapest', 'provider' => 'google']))
        ->toContain('src="https://www.google.com/maps/embed/v1/place?key=AIza-test&amp;q=Andr%C3%A1ssy%20%C3%BAt%2022%2C%20Budapest&amp;zoom=15"');
});

it('shows Mapbox as a picture with a token, else OpenStreetMap', function () use ($budapest) {
    expect($this->renderBlock('map', [...$budapest, 'provider' => 'mapbox']))->toContain('openstreetmap.org/export/embed.html');

    // @mago-expect lint:no-literal-password a made-up token: the test only checks it lands in the address.
    $this->settings(['map_mapbox_token' => 'pk.test']);

    expect($this->renderBlock('map', [...$budapest, 'provider' => 'mapbox']))
        ->toContain(
            '<img src="https://api.mapbox.com/styles/v1/mapbox/streets-v12/static/pin-l(19.0402,47.4979)/19.0402,47.4979,15/1280x720@2x?access_token=pk.test" alt="Deák Ferenc tér 1, Budapest"',
        );
});

it('shows only the address and links when the map cannot be drawn', function () {
    $html = $this->renderBlock('map', ['address' => 'Somewhere 1', 'provider' => 'osm']);

    expect($html)->not->toContain('lapis-map-frame')->toContain('Somewhere 1')->toContain('Open in Google Maps');
});

it('escapes what the editor typed', function () {
    expect($this->renderBlock('map', ['address' => '"><script>alert(1)</script>', 'provider' => 'google']))
        ->not
        ->toContain('<script>')
        ->toContain('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;');
});

it('holds Google Maps back until consent when the cookie consent plugin is there', function () use ($budapest) {
    $this->container->singleton(Map::class, new Map($this->container->get(Settings::class), $this->container->get(PluginRegistry::class), consent: true));

    expect($this->renderBlock('map', [...$budapest, 'provider' => 'google']))
        ->toMatch('#<template data-lapis-consent-content><iframe src="https://maps.google.com/[^"]+"[^>]*></iframe></template>#')
        ->toContain(
            '<p class="lapis-consent-placeholder" data-lapis-consent-placeholder>The map is shown by Google Maps, which sets cookies. <button type="button" data-lapis-consent="1">',
        );

    expect($this->renderBlock('map', [...$budapest, 'provider' => 'osm']))->not->toContain('<template');
});

it('adds its styles to pages with a map, and only to those', function () use ($budapest) {
    $this->assertSeeText($this->visit('/contact')->assertOk(), 'Map coming soon.');
    expect($this->visit('/contact')->body)->not->toContain('@layer lapis-map');

    $blocks = $this->container->get(BlockRepository::class);
    $blocks->saveDraft('global', 'map', 'map', [...$budapest, 'provider' => 'osm']);
    $blocks->publish();

    expect($this->visit('/contact')->assertOk()->body)->toMatch('#@layer lapis-map.*</style>\s*</head>#s')->toContain('class="lapis-map-frame"');
});

it('cleans what the editor saves', function () {
    $this->actingAsEditor();

    $this->api()->saveBlock('global', 'map', ['address' => ' Andrássy út 22 ', 'coordinates' => '999, 999', 'zoom' => '3', 'provider' => 'evil'], 'map')->assertOk();

    $this->assertDraft('global', 'map', ['address' => 'Andrássy út 22', 'coordinates' => '', 'zoom' => '15', 'provider' => 'osm']);
});
