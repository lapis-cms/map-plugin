<?php
/**
 * The look of the map block. Three ways to change it:
 *
 * 1. Variables, anywhere in the site's CSS (:root too):
 *      :root { --lapis-map-aspect-ratio: 4 / 3; --lapis-map-radius: 0; }
 * 2. Plain rules: these sit in @layer lapis-map behind :where(), so any
 *    rule of the site wins, whatever its specificity:
 *      .lapis-map-links { display: none; }
 * 3. Replace it: a site's components/x-map-style.view.php takes this one's
 *    place (an empty file: no styles from the plugin at all).
 *
 * The variables (with their defaults): aspect-ratio (16 / 9), radius (.5rem),
 * border (0), background (#e5e3df, while the map loads), gap (.5rem).
 * The classes: .lapis-map, .lapis-map-frame, .lapis-map-address, .lapis-map-links.
 */
?>
<style>
@layer lapis-map {
    :where(.lapis-map) { display: grid; gap: var(--lapis-map-gap, .5rem); }
    :where(.lapis-map-frame) {
        aspect-ratio: var(--lapis-map-aspect-ratio, 16 / 9);
        overflow: hidden;
        border: var(--lapis-map-border, 0);
        border-radius: var(--lapis-map-radius, .5rem);
        background: var(--lapis-map-background, #e5e3df);
    }
    :where(.lapis-map-frame iframe, .lapis-map-frame img) { display: block; width: 100%; height: 100%; border: 0; object-fit: cover; }
    :where(.lapis-map-frame .lapis-consent-placeholder) { height: 100%; box-sizing: border-box; margin: 0; display: grid; place-content: center; justify-items: center; gap: .75rem; overflow: auto; text-align: center; }
    :where(.lapis-map-address, .lapis-map-links) { margin: 0; }
    :where(.lapis-map-links) { display: flex; flex-wrap: wrap; gap: .25rem 1rem; }
}
/* While editing, a click on the map opens its fields instead of moving the map. */
html.lapis-editing [data-lapis-block] .lapis-map-frame > * { pointer-events: none; }
</style>
