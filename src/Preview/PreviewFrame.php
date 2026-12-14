<?php

namespace Tapp\FilamentMailBuilder\Preview;

/**
 * Prepares preview HTML for the admin's iframes. Only the copy shown in the frame changes. The stored and sent HTML
 * never go through here.
 */
final class PreviewFrame
{
    /**
     * Links in a preview would otherwise load inside the frame, where the app's frame-deny header blocks them.
     */
    public static function linksOpenInNewTab(string $html): string
    {
        $base = '<base target="_blank">';

        if (preg_match('/<head\b[^>]*>/i', $html, $head, PREG_OFFSET_CAPTURE)) {
            return substr_replace($html, $base, $head[0][1] + strlen($head[0][0]), 0);
        }

        if (preg_match('/<html\b[^>]*>/i', $html, $root, PREG_OFFSET_CAPTURE)) {
            return substr_replace($html, '<head>'.$base.'</head>', $root[0][1] + strlen($root[0][0]), 0);
        }

        return $base.$html;
    }
}
