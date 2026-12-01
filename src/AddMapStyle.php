<?php

declare(strict_types=1);

namespace Lapis\Map;

use Lapis\Events\PageRendered;
use Tempest\EventBus\EventHandler;
use Tempest\View\GenericView;
use Tempest\View\ViewRenderer;

use function str_contains;

/** A page with a map gets <x-map-style /> in its <head> (a site's own component replaces it). */
final readonly class AddMapStyle
{
    /** The views the style component is rendered with. */
    public function __construct(
        private ViewRenderer $views,
    ) {}

    /** Adds the styles to the <head> of a page with a map. */
    #[EventHandler]
    public function __invoke(PageRendered $event): void
    {
        if (! str_contains($event->html, 'class="lapis-map"')) {
            return;
        }

        $event->addToHead($this->views->render(new GenericView(__DIR__ . '/../components/style.view.php')));
    }
}
