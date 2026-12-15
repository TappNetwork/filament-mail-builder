<?php

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PublishTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveThemeTool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Tapp\FilamentMailBuilder\Tests\Fixtures\TokenUser;
use Tapp\FilamentMailBuilder\Tests\Fixtures\User;
use Workbench\App\Mail\WelcomeEmail;

function welcome(string $firstName = 'Alex'): WelcomeEmail
{
    return new WelcomeEmail($firstName, 'Acme Health', 'https://example.com/app');
}

function publishThemed(string $html): object
{
    $version = app(TemplateVersions::class)->save('auth.welcome', 'Welcome, {{ first_name }}', $html)->version;
    app(TemplateVersions::class)->publish('auth.welcome', $version->number, $version->content_hash);

    return $version;
}

function changeTheme(array $changes): void
{
    $publisher = TokenUser::query()->create(['name' => 'Publisher', 'email' => 'p'.uniqid().'@example.com', 'password' => 'x']);
    $publisher->abilities = ['save-theme-tool', 'mail-builder:publish'];

    MailBuilderServer::actingAs($publisher)->tool(SaveThemeTool::class, $changes)->assertOk();
}

it('applies a theme change to a live email in its render and in the mail that is sent, with no new version', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Old footer text.</p>', 'button_background' => '#111111']);
    $live = publishThemed(themedWelcomeHtml());

    $before = MailBuilder::render(welcome());
    expect($before->html)->toContain('background-color:#111111')
        ->and($before->html)->toContain('Old footer text.')
        ->and($before->text)->toContain('Old footer text.');

    changeTheme(['button_background' => '#0f766e', 'footer_html' => '<p>New footer text.</p>', 'font_family' => 'Georgia, serif']);

    $after = MailBuilder::render(welcome());
    expect($after->html)->toContain('background-color:#0f766e')
        ->and($after->html)->not->toContain('#111111')
        ->and($after->html)->toContain('New footer text.')
        ->and($after->html)->not->toContain('Old footer text.')
        ->and($after->html)->toContain('font-family:Georgia, serif')
        ->and($after->text)->toContain('New footer text.');

    Mail::fake();
    MailBuilder::send(welcome(), 'recipient@example.com');

    Mail::assertSent(TemplateMailable::class, fn (Mailable $mail): bool => $mail->hasTo('recipient@example.com')
        && str_contains($mail->rendered->html, 'background-color:#0f766e')
        && str_contains($mail->rendered->html, 'New footer text.')
        && ! str_contains($mail->rendered->html, 'Old footer text.')
        && str_contains($mail->rendered->text, 'New footer text.'));

    expect(EmailTemplate::query()->first()->versions()->count())->toBe(1)
        ->and(MailBuilder::published('auth.welcome')->content_hash)->toBe($live->content_hash);
});

it('renders the current theme in the admin page and the mcp preview', function () {
    $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('password')]));
    $live = publishThemed(themedWelcomeHtml());
    app(TemplateVersions::class)->save('auth.welcome', 'Welcome v2, {{ first_name }}', themedWelcomeHtml());
    $template = EmailTemplate::query()->firstOrFail();

    changeTheme(['button_background' => '#0f766e', 'footer_html' => '<p>Footer from the theme.</p>']);

    $page = Livewire::withQueryParams(['version' => 1])->test(ViewEmailTemplate::class, ['record' => $template->getRouteKey()]);
    expect(substr_count($page->html(), 'Footer from the theme.'))->toBeGreaterThanOrEqual(3);

    foreach (['highlighted', 'raw'] as $mode) {
        MailBuilderServer::tool(PreviewTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'variables' => $mode])
            ->assertOk()
            ->assertStructuredContentPath('text', fn (string $text): bool => str_contains($text, 'Footer from the theme.'))
            ->assertStructuredContentPath('source_html', fn (string $html): bool => str_contains($html, '{{ theme.footer }}') && ! str_contains($html, 'Footer from the theme.'))
            ->assertStructuredContentPath('content_hash', $live->content_hash);
    }

    $url = null;
    MailBuilderServer::tool(PreviewTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertOk()
        ->assertStructuredContentPath('preview_url', function ($value) use (&$url): bool {
            $url = $value;

            return true;
        });

    $this->get($url)->assertOk()->assertSee('Footer from the theme.', false);
});

it('keeps the approved content hash valid when only the theme changes', function () {
    $version = app(TemplateVersions::class)->save('auth.welcome', 'Welcome', themedWelcomeHtml())->version;

    changeTheme(['button_background' => '#0f766e']);

    $publisher = TokenUser::query()->create(['name' => 'Publisher', 'email' => 'pub@example.com', 'password' => 'x']);
    $publisher->abilities = ['mail-builder:publish'];

    MailBuilderServer::actingAs($publisher)->tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $version->content_hash])
        ->assertOk()
        ->assertStructuredContentPath('status', 'published');
});

it('leaves a template that typed its own footer and colors as it was saved, without a second footer', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Sent by Acme Health.</p>']);
    publishThemed(welcomeHtml());

    changeTheme(['button_background' => '#0f766e', 'footer_html' => '<p>New footer text.</p>']);

    $html = MailBuilder::render(welcome())->html;

    expect($html)->toContain('Sent by Acme Health.')
        ->and($html)->not->toContain('New footer text.')
        ->and($html)->not->toContain('#0f766e')
        ->and(substr_count($html, 'Sent by Acme Health.'))->toBe(1);
});

it('renders the logo from the theme, or nothing when there is none', function () {
    publishThemed(themedWelcomeHtml());

    expect(MailBuilder::render(welcome())->html)->not->toContain('<img');

    changeTheme(['logo_url' => 'https://cdn.example.com/logo.png', 'logo_alt' => 'Acme "Health"', 'logo_width' => 120]);

    expect(MailBuilder::render(welcome())->html)
        ->toContain('<img src="https://cdn.example.com/logo.png" alt="Acme &quot;Health&quot;" width="120"');

    changeTheme(['logo_url' => '']);

    expect(MailBuilder::render(welcome())->html)->not->toContain('<img');
});

it('never lets a logo url use a script scheme', function () {
    publishThemed(themedWelcomeHtml());
    app(ThemeRepository::class)->replace(['logo_url' => 'javascript:alert(1)']);

    $html = MailBuilder::render(welcome())->html;

    expect($html)->not->toContain('javascript:')->and($html)->toContain('src="#"');
});

it('does not expand a theme tag that arrives inside app data', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Secret footer.</p>']);
    publishThemed(themedWelcomeHtml());

    $html = MailBuilder::render(welcome('{{ theme.footer }}'))->html;

    expect($html)->toContain('Hello {{ theme.footer }}')
        ->and(substr_count($html, 'Secret footer.'))->toBe(1);
});

it('escapes theme values placed in attributes and styles', function () {
    publishThemed(themedWelcomeHtml());
    app(ThemeRepository::class)->replace(['font_family' => 'Georgia, "Times New Roman", serif']);

    $html = MailBuilder::render(welcome())->html;

    expect($html)->toContain('font-family:Georgia, &quot;Times New Roman&quot;, serif;')
        ->and($html)->not->toContain('font-family:Georgia, "Times');
});

it('rejects theme values that could break out of a style value or add markup', function (string $key, string $value) {
    expect(fn () => app(ThemeRepository::class)->replace([$key => $value]))->toThrow(InvalidArgumentException::class);
})->with([
    'font family closing the declaration' => ['font_family', 'Arial;}body{display:none'],
    'font family closing the attribute' => ['font_family', 'Arial"><script>'],
    'footer iframe' => ['footer_html', '<p>Hi</p><iframe src="https://x.example"></iframe>'],
    'footer handler' => ['footer_html', '<p onclick="x()">Hi</p>'],
    'footer javascript link' => ['footer_html', '<a href="javascript:alert(1)">Hi</a>'],
    'footer style block' => ['footer_html', '<style>body{display:none}</style>'],
    'footer variable tag' => ['footer_html', '<p>Hello {{ first_name }}</p>'],
    'logo alt variable tag' => ['logo_alt', '{{ first_name }}'],
]);

it('lists the theme tags in the guide with their current values', function () {
    app(ThemeRepository::class)->replace(['button_background' => '#0f766e', 'footer_html' => '<p>Footer.</p>']);

    MailBuilderServer::tool(GetGuideTool::class)
        ->assertOk()
        ->assertStructuredContentPath('theme_tags', fn ($tags): bool => in_array(['tag' => '{{ theme.button_background }}', 'fills' => '#0f766e'], $tags, true)
            && in_array(['tag' => '{{ theme.footer }}', 'fills' => '<p>Footer.</p>'], $tags, true)
            && in_array(['tag' => '{{ theme.logo }}', 'fills' => '(no logo set: expands to nothing)'], $tags, true))
        ->assertSee('Brand theme tags');
});
