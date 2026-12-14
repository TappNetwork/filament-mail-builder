<?php

use Filament\Forms\Components\ColorPicker;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Filament\Pages\ManageMailBuilderTheme;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveThemeTool;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;
use Tapp\FilamentMailBuilder\Tests\Fixtures\TokenUser;
use Tapp\FilamentMailBuilder\Tests\Fixtures\User;

function themeToken(array $abilities = ['get-theme-tool', 'save-theme-tool', 'mail-builder:publish']): TokenUser
{
    $user = TokenUser::query()->create(['name' => 'Agent', 'email' => 'theme'.uniqid().'@example.com', 'password' => 'x']);
    $user->abilities = $abilities;

    return $user;
}

it('reads the theme with saved fields and the rules', function () {
    app(ThemeRepository::class)->replace(['button_background' => '#be123c']);

    MailBuilderServer::tool(GetThemeTool::class)
        ->assertOk()
        ->assertStructuredContentPath('theme.button_background', '#be123c')
        ->assertStructuredContentPath('theme.font_family', 'Arial, Helvetica, sans-serif')
        ->assertStructuredContentPath('saved_fields', ['button_background'])
        ->assertStructuredContentPath('fields.content_width.max', 800);
});

it('saves only the fields an agent sends and keeps the rest', function () {
    app(ThemeRepository::class)->replace(['logo_url' => 'https://cdn.example.com/logo.png']);

    MailBuilderServer::actingAs(themeToken())->tool(SaveThemeTool::class, ['button_background' => '#0f766e', 'footer_html' => '<p>Sent by Acme Health.</p>'])
        ->assertOk()
        ->assertStructuredContentPath('changed_fields', ['button_background', 'footer_html'])
        ->assertStructuredContentPath('theme.button_background', '#0f766e');

    expect(app(ThemeRepository::class)->resolved())
        ->toMatchArray(['button_background' => '#0f766e', 'footer_html' => '<p>Sent by Acme Health.</p>', 'logo_url' => 'https://cdn.example.com/logo.png']);

    MailBuilderServer::tool(GetGuideTool::class)
        ->assertStructuredContentPath('theme.button_background', '#0f766e')
        ->assertStructuredContentPath('required_footer_html', '<p>Sent by Acme Health.</p>');
});

it('makes later template saves use the footer tag when an agent sets a footer', function () {
    MailBuilderServer::actingAs(themeToken())->tool(SaveThemeTool::class, ['footer_html' => '<p>Questions? Call Acme Health.</p>'])->assertOk();

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome', 'html' => welcomeHtml()])
        ->assertHasErrors(['The brand footer is missing. Put {{ theme.footer }}']);

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome', 'html' => themedWelcomeHtml()])
        ->assertOk();
});

it('refuses to save the theme without the publish ability', function (array $abilities) {
    MailBuilderServer::actingAs(themeToken($abilities))->tool(SaveThemeTool::class, ['button_background' => '#000000'])
        ->assertHasErrors(['This token cannot save the theme. It needs the mail-builder:publish ability.']);

    expect(app(ThemeRepository::class)->stored())->toBe([]);
})->with([
    'designer' => [['get-theme-tool', 'save-theme-tool']],
    'wildcard' => [['*']],
]);

it('refuses to save the theme without a token', function () {
    MailBuilderServer::tool(SaveThemeTool::class, ['button_background' => '#000000'])
        ->assertHasErrors(['Saving the theme needs a Sanctum token']);

    expect(app(ThemeRepository::class)->stored())->toBe([]);
});

it('rejects a theme the admin form would reject and saves nothing', function (array $changes, string $error) {
    MailBuilderServer::actingAs(themeToken())->tool(SaveThemeTool::class, $changes)
        ->assertHasErrors([$error]);

    expect(app(ThemeRepository::class)->stored())->toBe([]);
})->with([
    'bad color' => [['button_background' => 'teal'], '`button_background` must be a hex color'],
    'too wide' => [['content_width' => 900], '`content_width` must be <= 800'],
    'font too big' => [['font_size' => 40], '`font_size` must be <= 32'],
    'empty required field' => [['font_family' => ''], '`font_family` is required'],
    'script in footer' => [['footer_html' => '<script>x()</script>'], '`footer_html` contains disallowed markup'],
    'unknown field' => [['brand_name' => 'Acme'], 'Unknown theme key `brand_name`'],
    'nothing to change' => [[], 'Send at least one theme field'],
]);

describe('Brand theme page', function () {
    beforeEach(function () {
        $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('password')]));
    });

    it('still saves the theme from the admin form', function () {
        Livewire::test(ManageMailBuilderTheme::class)
            ->fillForm(['button_background' => '#0f766e', 'footer_html' => '<p>Sent by Acme Health.</p>'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Brand theme saved');

        expect(app(ThemeRepository::class)->resolved())->toMatchArray(['button_background' => '#0f766e', 'footer_html' => '<p>Sent by Acme Health.</p>']);
    });

    it('edits every color with a color picker', function () {
        $colors = collect(ThemeSchema::definition())->filter(fn (array $rule): bool => $rule['hex'] ?? false)->keys();

        expect($colors)->not->toBeEmpty();

        $component = Livewire::test(ManageMailBuilderTheme::class);
        foreach ($colors as $key) {
            $component->assertFormFieldExists($key, 'form', fn ($field): bool => $field instanceof ColorPicker);
        }
    });

    it('shows what an agent saved', function () {
        MailBuilderServer::actingAs(themeToken())->tool(SaveThemeTool::class, ['button_background' => '#0f766e'])->assertOk();

        Livewire::test(ManageMailBuilderTheme::class)->assertSchemaStateSet(['button_background' => '#0f766e'], 'form');
    });

    it('rejects the same values the tool rejects', function () {
        Livewire::test(ManageMailBuilderTheme::class)
            ->fillForm(['content_width' => 900])
            ->call('save')
            ->assertHasFormErrors(['content_width']);

        Livewire::test(ManageMailBuilderTheme::class)
            ->fillForm(['button_background' => 'teal'])
            ->call('save')
            ->assertNotified('Theme not saved');

        expect(app(ThemeRepository::class)->stored())->toBe([]);
    });

    it('saves with an empty logo and footer', function () {
        Livewire::test(ManageMailBuilderTheme::class)
            ->fillForm(['logo_url' => null, 'logo_width' => null, 'footer_html' => null])
            ->call('save')
            ->assertNotified('Brand theme saved');
    });

    it('is open to panel users unless the app names a gate', function () {
        expect(ManageMailBuilderTheme::canAccess())->toBeTrue();

        config()->set('filament-mail-builder.authorization.theme', 'manageMailBuilderTheme');
        expect(ManageMailBuilderTheme::canAccess())->toBeFalse();

        Gate::define('manageMailBuilderTheme', fn (User $user): bool => $user->email === 'admin@example.com');
        expect(ManageMailBuilderTheme::canAccess())->toBeTrue();
    });
});
