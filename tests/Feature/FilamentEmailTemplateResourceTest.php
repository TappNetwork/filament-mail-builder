<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Preview\PreviewLinks;
use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Tapp\FilamentMailBuilder\Tests\Fixtures\User;

beforeEach(function () {
    $this->actingAs(User::query()->create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]));

    $versions = app(TemplateVersions::class);
    $this->v1 = $versions->save('auth.welcome', 'Welcome v1', welcomeHtml())->version;
    $this->v2 = $versions->save('auth.welcome', 'Welcome v2', welcomeHtml())->version;
    $this->template = EmailTemplate::query()->where('key', 'auth.welcome')->firstOrFail();
});

it('lists templates read-only', function () {
    Livewire::test(ListEmailTemplates::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$this->template])
        ->assertActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('edit', record: $this->template)
        ->assertTableActionDoesNotExist('delete', record: $this->template)
        ->assertTableActionExists('view', record: $this->template);

    expect(EmailTemplateResource::canCreate())->toBeFalse()
        ->and(EmailTemplateResource::hasPage('edit'))->toBeFalse();
});

function viewTemplate(array $query = [])
{
    return Livewire::withQueryParams($query)->test(ViewEmailTemplate::class, ['record' => test()->template->getRouteKey()]);
}

it('heads the page with the template name, when it is sent and its key', function () {
    viewTemplate()
        ->assertOk()
        ->assertSee('Welcome email')
        ->assertSee('Sent when an account is created.')
        ->assertSee('auth.welcome')
        ->assertDontSee('Published version');
});

it('shows the latest draft and says so when nothing is live', function () {
    viewTemplate()
        ->assertSee(['Not live', 'Latest draft · v2', 'Welcome v2', 'Sample values', 'Variable tags', 'data-mail-builder-variable'])
        ->assertDontSee(['Welcome v1', 'Live · v']);
});

it('shows what is live and the latest draft when they differ', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 1, $this->v1->content_hash);

    viewTemplate()
        ->assertSeeInOrder(['Live · v1', 'Welcome v1', 'Latest draft · v2', 'Welcome v2']);
});

it('shows only what is live when no newer draft exists', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 2, $this->v2->content_hash);

    viewTemplate()
        ->assertSee(['Live · v2', 'Welcome v2'])
        ->assertDontSee(['Latest draft', 'Not live']);
});

it('previews a version from the history on demand', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 2, $this->v2->content_hash);

    viewTemplate()
        ->assertDontSee('Preview of v')
        ->assertSee(['Preview v1', 'Preview v2'])
        ->set('version', 1)
        ->assertSee(['Preview of v1 · Draft', 'Welcome v1', 'Close preview'])
        ->set('version', null)
        ->assertDontSee('Preview of v');
});

it('opens the version named in the query string', function () {
    viewTemplate(['version' => 1])->assertSee(['Preview of v1', 'Welcome v1']);
});

it('labels versions live, previously published or draft in the history', function () {
    $versions = app(TemplateVersions::class);
    $versions->save('auth.welcome', 'Welcome v3', welcomeHtml());
    $versions->publish('auth.welcome', 1, $this->v1->content_hash);
    $versions->publish('auth.welcome', 2, $this->v2->content_hash);

    $html = viewTemplate()->html();
    $history = substr($html, strpos($html, 'Version history'));

    expect(preg_match_all('/>\s*(Live|Previous|Draft)\s*<\/span>/', $history, $matches))->toBe(3)
        ->and($matches[1])->toBe(['Draft', 'Live', 'Previous']);
});

it('offers no way to change a template from the admin', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 1, $this->v1->content_hash);

    viewTemplate()
        ->assertOk()
        ->assertActionDoesNotExist('publish')
        ->assertActionDoesNotExist('delete')
        ->assertActionDoesNotExist('edit');

    expect(MailBuilder::published('auth.welcome')->number)->toBe(1)
        ->and(EmailTemplateResource::hasPage('edit'))->toBeFalse()
        ->and(EmailTemplateResource::hasPage('create'))->toBeFalse();
});

it('shows saved times in the display timezone', function () {
    config()->set('filament-mail-builder.display_timezone', 'America/New_York');
    $this->v2->forceFill(['created_at' => '2026-12-09 17:35:00'])->save();

    viewTemplate()->assertSee('Saved Dec 9, 2026 12:35 PM EST');
});

it('sandboxes the preview iframe so email scripts cannot run in the admin', function () {
    $mode = ['subject' => 'Hi', 'html' => '<html><body><script>alert(1)</script></body></html>'];
    $html = view('filament-mail-builder::filament.preview', ['modes' => ['highlighted' => $mode, 'raw' => $mode]])->render();

    expect($html)->toContain('sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"')
        ->and($html)->not->toContain('allow-scripts');
});

it('shows a version of a key the app no longer registers with its tags and no empty highlights', function () {
    config()->set('filament-mail-builder.templates', []);

    $html = str_replace(['\\\\u003E', '\\\\u003C', '\\\\u0022', '\\\\\\/'], ['>', '<', '"', '/'], viewTemplate()->html());

    expect($html)->toContain('>{{ first_name }}</span>')
        ->and($html)->not->toMatch('/data-mail-builder-variable="[^"]*"[^>]*><\/span>/')
        ->and($html)->toContain('The app no longer sends this email.');
});

it('renders each preview mode once per request', function () {
    $renderer = new class extends HtmlRenderer
    {
        public int $calls = 0;

        public function preview(string $subject, string $html, array $data, PreviewVariables $variables): RenderedEmail
        {
            $this->calls++;

            return parent::preview($subject, $html, $data, $variables);
        }
    };
    app()->instance(HtmlRenderer::class, $renderer);

    viewTemplate()->assertSee('Welcome v2');

    expect($renderer->calls)->toBe(2);
});

it('previews in the admin without caching a copy of the email', function () {
    config()->set('cache.default', 'array');

    $previewKeys = fn (): array => array_filter(
        array_keys(Cache::store('array')->getStore()->all(false)),
        fn (string $key): bool => str_contains($key, 'filament-mail-builder:preview:'),
    );

    viewTemplate()->assertSee('Welcome v2');
    expect($previewKeys())->toBeEmpty();

    app(PreviewLinks::class)->create('<html></html>');
    expect($previewKeys())->not->toBeEmpty();
});

it('falls back to the app timezone when display_timezone is not a timezone', function () {
    config()->set('app.timezone', 'UTC');
    config()->set('filament-mail-builder.display_timezone', 'Mars/Olympus_Mons');
    $this->v2->forceFill(['created_at' => '2026-12-09 17:35:00'])->save();

    viewTemplate()->assertOk()->assertSee('Saved Dec 9, 2026 5:35 PM UTC');
});

it('flips the preview with one switch and labels the change note', function () {
    app(TemplateVersions::class)->save('auth.welcome', 'Welcome v3', welcomeHtml(), 'Tighter intro');

    viewTemplate()
        ->assertSeeHtml('role="switch"')
        ->assertDontSeeHtml('aria-pressed')
        ->assertSee('Note: Tighter intro');
});

it('measures the preview from the collapsed iframe so its height cannot grow', function () {
    expect(file_get_contents(__DIR__.'/../../resources/views/filament/preview.blade.php'))->toContain("frame.style.height = '0px';");
});

it('says so when a template has no versions', function () {
    $empty = EmailTemplate::query()->create(['key' => 'auth.empty', 'name' => 'Empty']);

    Livewire::test(ViewEmailTemplate::class, ['record' => $empty->getRouteKey()])
        ->assertOk()
        ->assertSee('No versions yet.')
        ->assertDontSee('Sample values');
});

it('loads the versions once per render', function () {
    DB::enableQueryLog();

    viewTemplate()->assertSee('Welcome v2');

    $versionQueries = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'from "email_template_versions"'));
    expect($versionQueries)->toHaveCount(1);
});
