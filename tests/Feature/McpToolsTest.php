<?php

use Illuminate\Support\Facades\Http;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PublishTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveTemplateTool;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Tapp\FilamentMailBuilder\Tests\Fixtures\TokenUser;

it('registers exactly the five mcp-first tools', function () {
    MailBuilderServer::tools()
        ->assertRegistered([GetGuideTool::class, GetTemplateTool::class, SaveTemplateTool::class, PreviewTemplateTool::class, PublishTemplateTool::class]);
});

it('guides agents with the rules, variables per key and the required footer', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Sent by Acme Health.</p>']);

    MailBuilderServer::tool(GetGuideTool::class)
        ->assertOk()
        ->assertSee('Lint errors (save is rejected)')
        ->assertSee('<!DOCTYPE html>')
        ->assertStructuredContentPath('required_footer_html', '<p>Sent by Acme Health.</p>')
        ->assertStructuredContentPath('templates.0.key', 'auth.welcome')
        ->assertStructuredContentPath('templates.0.variables.first_name.sample', 'Alex')
        ->assertStructuredContentPath('templates.0.published', null);
});

it('saves a draft through mcp and returns its version and hash', function () {
    MailBuilderServer::tool(SaveTemplateTool::class, [
        'key' => 'auth.welcome',
        'subject' => 'Welcome, {{ first_name }}',
        'html' => welcomeHtml(),
        'note' => 'First design',
    ])
        ->assertOk()
        ->assertStructuredContentPath('version', 1)
        ->assertStructuredContentPath('status', 'draft')
        ->assertStructuredContentPath('created', true)
        ->assertStructuredContentPath('content_hash', app(TemplateVersions::class)->find('auth.welcome')->content_hash);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('rejects a save with lint errors', function () {
    MailBuilderServer::tool(SaveTemplateTool::class, [
        'key' => 'auth.welcome',
        'subject' => 'Welcome',
        'html' => str_replace('</body>', '<script>x()</script></body>', welcomeHtml()),
    ])
        ->assertHasErrors(['<script> is not allowed']);

    expect(app(TemplateVersions::class)->find('auth.welcome'))->toBeNull();
});

it('previews a saved version as a png from the cloudflare driver', function () {
    config()->set('filament-mail-builder.preview.cloudflare.api_token', 'test-token');
    config()->set('filament-mail-builder.preview.cloudflare.account_id', 'acct-123');
    Http::fake(['api.cloudflare.com/*' => Http::response(fakePng(), 200, ['Content-Type' => 'image/png'])]);
    $version = app(TemplateVersions::class)->save('auth.welcome', 'Welcome, {{ first_name }}', welcomeHtml())->version;

    MailBuilderServer::tool(PreviewTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertOk()
        ->assertSee(base64_encode(fakePng()))
        ->assertStructuredContentPath('content_hash', $version->content_hash)
        ->assertStructuredContentPath('saved', true)
        ->assertStructuredContentPath('subject', 'Welcome, Alex')
        ->assertStructuredContentPath('image', 'attached')
        ->assertSee('Hello Alex')
        ->assertSee('mail-builder/previews/');

    Http::assertSent(fn ($request): bool => str_contains($request['html'], 'Hello Alex'));
});

it('previews unsaved html without an image when no driver is configured', function () {
    MailBuilderServer::tool(PreviewTemplateTool::class, [
        'key' => 'auth.welcome',
        'subject' => 'Hi {{ first_name }}',
        'html' => welcomeHtml(),
        'sample_data_json' => json_encode(['first_name' => 'Sam <b>']),
    ])
        ->assertOk()
        ->assertStructuredContentPath('saved', false)
        ->assertStructuredContentPath('version', null)
        ->assertStructuredContentPath('subject', 'Hi Sam <b>')
        ->assertSee('Hello Sam &lt;b&gt;')
        ->assertSee('unavailable: No preview driver is configured');

    expect(app(TemplateVersions::class)->find('auth.welcome'))->toBeNull();
});

it('reads a version with its history', function () {
    $versions = app(TemplateVersions::class);
    $v1 = $versions->save('auth.welcome', 'Welcome v1', welcomeHtml())->version;
    $versions->publish('auth.welcome', 1, $v1->content_hash);
    $versions->save('auth.welcome', 'Welcome v2', welcomeHtml(), 'Shorter subject');

    MailBuilderServer::tool(GetTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertOk()
        ->assertStructuredContentPath('version', 2)
        ->assertStructuredContentPath('status', 'draft')
        ->assertStructuredContentPath('history.0.note', 'Shorter subject')
        ->assertStructuredContentPath('history.1.status', 'published');
});

it('publishes only with the approved hash', function () {
    $versions = app(TemplateVersions::class);
    $approved = $versions->save('auth.welcome', 'Welcome', welcomeHtml())->version;
    $versions->save('auth.welcome', 'Welcome!', welcomeHtml());

    MailBuilderServer::tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 2, 'content_hash' => $approved->content_hash])
        ->assertHasErrors(['Preview it again']);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();

    MailBuilderServer::tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $approved->content_hash])
        ->assertOk()
        ->assertStructuredContentPath('status', 'published');

    expect(MailBuilder::published('auth.welcome')->number)->toBe(1);
});

it('needs the publish ability on a token, separate from the design tools', function () {
    $version = app(TemplateVersions::class)->save('auth.welcome', 'Welcome', welcomeHtml())->version;
    $designer = TokenUser::query()->create(['name' => 'Designer', 'email' => 'designer@example.com', 'password' => 'x']);
    $designer->abilities = ['get-guide-tool', 'get-template-tool', 'save-template-tool', 'preview-template-tool'];

    MailBuilderServer::actingAs($designer)
        ->tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $version->content_hash])
        ->assertHasErrors(['needs the publish-template-tool ability']);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();

    $designer->abilities[] = 'publish-template-tool';

    MailBuilderServer::actingAs($designer)
        ->tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $version->content_hash])
        ->assertOk();

    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();
});
