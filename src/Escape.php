<?php

declare(strict_types=1);

namespace Lapis\Map;

use function htmlspecialchars;

use const ENT_QUOTES;

/** HTML escaping for what the map writes. */
final class Escape
{
    /** Text, or an attribute's value, escaped for HTML. */
    public static function html(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, encoding: 'UTF-8');
    }
}
