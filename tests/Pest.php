<?php

use Tapp\FilamentMailBuilder\Preview\PreviewScreenshots;
use Tapp\FilamentMailBuilder\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function welcomeHtml(): string
{
    return (string) file_get_contents(__DIR__.'/Fixtures/emails/welcome.html');
}

function themedWelcomeHtml(): string
{
    return (string) file_get_contents(__DIR__.'/Fixtures/emails/welcome-themed.html');
}

function fakePng(): string
{
    return "\x89PNG\r\n\x1a\nfake-png-bytes";
}

function fakeScreenshots(): void
{
    app()->instance(PreviewScreenshots::class, new class extends PreviewScreenshots
    {
        public function png(string $html, ?int $width = null): string
        {
            return fakePng();
        }
    });
}
