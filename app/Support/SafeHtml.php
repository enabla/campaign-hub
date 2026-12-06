<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class SafeHtml
{
    /** Removes scripts, event handlers and other unsafe markup from editor HTML. */
    public static function clean(?string $html): string
    {
        $config = (new HtmlSanitizerConfig())->allowSafeElements();

        return (new HtmlSanitizer($config))->sanitize((string) $html);
    }
}
