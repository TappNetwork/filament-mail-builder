<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tapp\FilamentMailBuilder\Preview\PreviewLinks;
use Tapp\FilamentMailBuilder\Preview\PreviewScreenshots;
use Tapp\FilamentMailBuilder\Preview\PreviewUnavailable;
use Tapp\FilamentMailBuilder\Preview\TemplatePreviewer;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;

function setCloudflareCredentials(): void
{
    config()->set('filament-mail-builder.preview.cloudflare.api_token', 'test-token');
    config()->set('filament-mail-builder.preview.cloudflare.account_id', 'acct-123');
}

it('uses cloudflare when its credentials are set and posts the html to the screenshot endpoint', function () {
    setCloudflareCredentials();
    Http::fake(['api.cloudflare.com/*' => Http::response(fakePng(), 200, ['Content-Type' => 'image/png'])]);

    $png = app(PreviewScreenshots::class)->png('<html><body>Hi</body></html>', 375);

    expect($png)->toBe(fakePng());
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.cloudflare.com/client/v4/accounts/acct-123/browser-run/screenshot'
        && $request->hasHeader('Authorization', 'Bearer test-token')
        && $request['html'] === '<html><body>Hi</body></html>'
        && $request['viewport']['width'] === 375
        && $request['screenshotOptions']['fullPage'] === true
        && $request['setJavaScriptEnabled'] === false);
});

it('falls back to services.cloudflare credentials', function () {
    config()->set('services.cloudflare', ['api_token' => 'svc-token', 'account_id' => 'svc-acct']);

    expect(app(PreviewScreenshots::class)->driverName())->toBe('cloudflare');
});

it('lets an explicit driver win over cloudflare credentials', function () {
    setCloudflareCredentials();
    config()->set('filament-mail-builder.preview.driver', 'none');

    expect(app(PreviewScreenshots::class)->driverName())->toBe('none')
        ->and(fn () => app(PreviewScreenshots::class)->png('<html></html>'))->toThrow(PreviewUnavailable::class);
});

it('reports no driver when nothing is configured', function () {
    expect(app(PreviewScreenshots::class)->driverName())->toBe('none');
});

it('turns a cloudflare error into an unavailable preview', function () {
    setCloudflareCredentials();
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false], 403)]);

    app(PreviewScreenshots::class)->png('<html></html>');
})->throws(PreviewUnavailable::class, 'Cloudflare Browser Run failed');

it('serves a preview at a signed url with a script-blocking policy', function () {
    $url = app(PreviewLinks::class)->create('<html><body>Preview body</body></html>');

    $this->get($url)
        ->assertOk()
        ->assertSee('Preview body', escape: false)
        ->assertHeader('Content-Security-Policy', "default-src 'none'; img-src https: data:; style-src 'unsafe-inline'; font-src https:");

    $this->get(preg_replace('/signature=[^&]+/', 'signature=tampered', $url))->assertForbidden();
    $this->get(strtok($url, '?'))->assertForbidden();
});

it('expires preview urls', function () {
    $url = app(PreviewLinks::class)->create('<html><body>Old</body></html>');

    $this->travel(31)->minutes();

    $this->get($url)->assertForbidden();
});

it('shares a signed link only for the key\'s own sample data', function () {
    $definition = app(TemplateRegistry::class)->get('auth.welcome');
    $previewer = app(TemplatePreviewer::class);

    $own = $previewer->preview($definition, 'Hi', welcomeHtml(), withImage: false);
    $withOverrides = $previewer->preview($definition, 'Hi', welcomeHtml(), ['first_name' => 'Real Person Name'], withImage: false);

    expect($own->url)->not->toBeNull()
        ->and($withOverrides->url)->toBeNull()
        ->and($withOverrides->rendered->html)->toContain('Real Person Name');

    $this->get($own->url)->assertOk()->assertDontSee('Real Person Name');
});
