<?php

use Tapp\FilamentMailBuilder\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function welcomeHtml(): string
{
    return (string) file_get_contents(__DIR__.'/Fixtures/emails/welcome.html');
}

function fakePng(): string
{
    return "\x89PNG\r\n\x1a\nfake-png-bytes";
}
