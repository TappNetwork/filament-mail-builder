<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Symfony\Component\HttpFoundation\Response;

class PreviewController
{
    public function __invoke(string $preview, PreviewLinks $links): Response
    {
        $html = $links->find($preview);

        abort_if($html === null, 404);

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Security-Policy', "default-src 'none'; img-src https: data:; style-src 'unsafe-inline'; font-src https:")
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'private, no-store');
    }
}
