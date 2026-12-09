<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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

    Gate::define('publishEmailTemplate', fn (User $user): bool => $user->email === 'admin@example.com');

    $versions = app(TemplateVersions::class);
    $this->v1 = $versions->save('auth.welcome', 'Welcome v1', welcomeHtml())->version;
    $this->v2 = $versions->save('auth.welcome', 'Welcome v2', welcomeHtml())->version;
    $this->template = EmailTemplate::query()->where('key', 'auth.welcome')->firstOrFail();
});

it('lists templates read-only', function () {
    Livewire::test(ListEmailTemplates::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$this->template])
        ->assertActionDoesNotExist('create');

    expect(EmailTemplateResource::canCreate())->toBeFalse()
        ->and(EmailTemplateResource::hasPage('edit'))->toBeFalse();
});

function viewTemplate(array $query = [])
{
    return Livewire::withQueryParams($query)->test(ViewEmailTemplate::class, ['record' => test()->template->getRouteKey()]);
}

function publishFromPage($page, $version, ?string $hash = null)
{
    return $page->callAction(TestAction::make('publish')->arguments(['version' => $version->number, 'hash' => $hash ?? $version->content_hash]));
}

it('heads the page with the template name, when it is sent and its key', function () {
    viewTemplate()
        ->assertOk()
        ->assertSee('Welcome email')
        ->assertSee('Sent when an account is created.')
        ->assertSee('auth.welcome')
        ->assertDontSee('Published version');
});

it('shows the newest version inline when nothing is live', function () {
    viewTemplate()
        ->assertSee(['Welcome v2', 'Draft', 'Sample values', 'Variable tags', 'data-mail-builder-variable']);
});

it('shows the live version by default and switches versions in place', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 1, $this->v1->content_hash);

    viewTemplate()
        ->assertSee('Welcome v1')
        ->assertDontSee(['Welcome v2', 'Publish'])
        ->set('version', 2)
        ->assertSee(['Welcome v2', 'Publish'])
        ->assertDontSee('Welcome v1');
});

it('opens the version named in the query string', function () {
    viewTemplate(['version' => 1])->assertSee('Welcome v1')->assertDontSee('Welcome v2');
});

it('labels versions live, previously published or draft', function () {
    $versions = app(TemplateVersions::class);
    $v3 = $versions->save('auth.welcome', 'Welcome v3', welcomeHtml())->version;
    $versions->publish('auth.welcome', 1, $this->v1->content_hash);
    $versions->publish('auth.welcome', 2, $this->v2->content_hash);

    viewTemplate()->assertSeeInOrder(['v3 · Draft', 'v2 · Live', 'v1 · Previous']);
});

it('shows saved times in the display timezone', function () {
    config()->set('filament-mail-builder.display_timezone', 'America/New_York');
    $this->v2->forceFill(['created_at' => '2026-12-09 17:35:00'])->save();

    viewTemplate()->assertSee('Saved Dec 9, 2026 12:35 PM EST');
});

it('publishes the shown version and rolls back to an older one', function () {
    $page = viewTemplate();

    publishFromPage($page, $this->v2)->assertHasNoActionErrors();
    expect(MailBuilder::published('auth.welcome')->number)->toBe(2);

    $page->assertActionHidden(TestAction::make('publish')->arguments(['version' => 2, 'hash' => $this->v2->content_hash]))
        ->assertActionHasLabel(TestAction::make('publish')->arguments(['version' => 1, 'hash' => $this->v1->content_hash]), 'Roll back to this');
    publishFromPage($page, $this->v1);

    expect(MailBuilder::published('auth.welcome')->number)->toBe(1);
});

it('refuses to publish when the hash is not the one shown', function () {
    publishFromPage(viewTemplate(), $this->v2, str_repeat('0', 64))->assertNotified('Not published');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('keeps publishing behind the publishEmailTemplate gate', function () {
    $this->actingAs(User::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => bcrypt('password')]));

    viewTemplate()
        ->assertActionHidden(TestAction::make('publish')->arguments(['version' => 2, 'hash' => $this->v2->content_hash]))
        ->call('mountAction', 'publish', ['version' => 2, 'hash' => $this->v2->content_hash])
        ->call('callMountedAction');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('denies publishing when the app defines no gate', function () {
    config()->set('filament-mail-builder.authorization.publish', 'undefinedAbility');

    viewTemplate()->assertActionHidden(TestAction::make('publish')->arguments(['version' => 2, 'hash' => $this->v2->content_hash]));

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('sandboxes the preview iframe so email scripts cannot run in the admin', function () {
    $mode = ['subject' => 'Hi', 'html' => '<html><body><script>alert(1)</script></body></html>'];
    $html = view('filament-mail-builder::filament.preview', ['modes' => ['highlighted' => $mode, 'raw' => $mode]])->render();

    expect($html)->toContain('sandbox="allow-same-origin"')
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

it('selects the shown version in the dropdown when a newer draft exists', function () {
    $versions = app(TemplateVersions::class);
    $versions->publish('auth.welcome', 1, $this->v1->content_hash);
    $versions->publish('auth.welcome', 2, $this->v2->content_hash);
    $versions->save('auth.welcome', 'Welcome v3', welcomeHtml());

    viewTemplate()
        ->assertSet('version', 2)
        ->assertSee('Welcome v2')
        ->assertDontSee('Welcome v3');
});

it('falls back to the app timezone when display_timezone is not a timezone', function () {
    config()->set('app.timezone', 'UTC');
    config()->set('filament-mail-builder.display_timezone', 'Mars/Olympus_Mons');
    $this->v2->forceFill(['created_at' => '2026-12-09 17:35:00'])->save();

    viewTemplate()->assertOk()->assertSee('Saved Dec 9, 2026 5:35 PM UTC');
});

it('says so when a template has no versions', function () {
    $empty = EmailTemplate::query()->create(['key' => 'auth.empty', 'name' => 'Empty']);

    Livewire::test(ViewEmailTemplate::class, ['record' => $empty->getRouteKey()])
        ->assertOk()
        ->assertSee('No versions yet.')
        ->assertDontSee('Sample values');
});

it('publishes nothing for a version number this template does not have', function () {
    $other = EmailTemplate::query()->create(['key' => 'auth.other', 'name' => 'Other']);
    $foreign = $other->versions()->create(['number' => 3, 'subject' => 'Other', 'html' => welcomeHtml(), 'content_hash' => str_repeat('b', 64)]);

    viewTemplate()
        ->assertActionHidden(TestAction::make('publish')->arguments(['version' => 3, 'hash' => $foreign->content_hash]))
        ->call('mountAction', 'publish', ['version' => 3, 'hash' => $foreign->content_hash])
        ->call('callMountedAction');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse()
        ->and($other->refresh()->published_version_id)->toBeNull();
});

it('does not republish the live version', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 2, $this->v2->content_hash);
    $publishedAt = $this->v2->refresh()->published_at;
    $this->travel(5)->minutes();

    viewTemplate()
        ->call('mountAction', 'publish', ['version' => 2, 'hash' => $this->v2->content_hash])
        ->call('callMountedAction')
        ->assertNotNotified('v2 is live');

    expect($this->v2->refresh()->published_at->equalTo($publishedAt))->toBeTrue();
});

it('loads the versions once per render', function () {
    DB::enableQueryLog();

    viewTemplate()->assertSee('Welcome v2');

    $versionQueries = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'from "email_template_versions"'));
    expect($versionQueries)->toHaveCount(1);
});
