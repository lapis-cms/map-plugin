<?php

declare(strict_types=1);

namespace Lapis\Map;

use Lapis\Plugins\PluginRegistry;
use Lapis\Settings\Settings;

use function array_key_exists;
use function in_array;
use function is_string;
use function max;
use function min;
use function Tempest\Intl\translate;
use function trim;

/**
 * Renders a map block's value: an embed of its provider and links to the
 * map apps. OpenStreetMap and Mapbox need the coordinates; Google Maps
 * also finds an address. Google Maps sets cookies, so with the
 * lapis/cookie-consent plugin installed it waits for consent.
 *
 */
final readonly class Map
{
    /** Providers whose embed sets cookies. */
    private const array SETS_COOKIES = ['google'];

    /** Whether lapis/cookie-consent is there to hold back an embed that sets cookies. */
    private bool $consent;

    /** The keys come from the settings; $consent is for tests (by default: is lapis/cookie-consent installed). */
    public function __construct(
        private Settings $settings,
        PluginRegistry $plugins,
        ?bool $consent = null,
    ) {
        $this->consent = $consent ?? array_key_exists('cookie-consent', $plugins->plugins);
    }

    /** The block's HTML: the map (OpenStreetMap when its own cannot be drawn), the address and the links. */
    public function render(mixed $value): string
    {
        $value = MapValue::clean($value);

        if (null === $value) {
            return '';
        }

        $address = $value['address'];
        $at = Coordinates::parse($value['coordinates']);
        $zoom = max(1, min(20, (int) $value['zoom']));
        $embed = $this->embed($value['provider'], $address, $at, $zoom) ?? (null === $at ? null : Embed::osm($at, $zoom, $address));

        return (
            '<div class="lapis-map">'
            . (null === $embed ? '' : "<div class=\"lapis-map-frame\">{$embed}</div>")
            . ('' === $address ? '' : '<p class="lapis-map-address">' . Escape::html($address) . '</p>')
            . '<p class="lapis-map-links">'
            . MapLinks::of($address, $at, $zoom)
            . '</p></div>'
        );
    }

    /** The provider's embed, held back until consent when it sets cookies and lapis/cookie-consent is there. */
    private function embed(string $provider, string $address, ?Coordinates $at, int $zoom): ?string
    {
        $html = match ($provider) {
            'google' => Embed::google($this->setting('map_google_key'), $address, $at, $zoom),
            'mapbox' => null === $at ? null : Embed::mapbox($this->setting('map_mapbox_token'), $at, $zoom, $address),
            default => null === $at ? null : Embed::osm($at, $zoom, $address),
        };

        if (null === $html || ! $this->consent || ! in_array($provider, self::SETS_COOKIES, strict: true)) {
            return $html;
        }

        // The cookie consent plugin's contract: held back in a template, a placeholder until accepted.
        return (
            "<template data-lapis-consent-content>{$html}</template>"
            . '<p class="lapis-consent-placeholder" data-lapis-consent-placeholder>'
            . Escape::html(translate('map.needs_consent', provider: 'Google Maps'))
            . ' <button type="button" data-lapis-consent="1">'
            . Escape::html(translate('cookie_consent.accept'))
            . '</button></p>'
        );
    }

    /** A setting as trimmed text. */
    private function setting(string $key): string
    {
        return self::string($this->settings->get($key));
    }

    /** A value as trimmed text ('' for anything else). */
    private static function string(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
