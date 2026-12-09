<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\RelationManagers\VersionsRelationManager;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Preview\PreviewLinks;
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

it('shows the versions of a template', function () {
    Livewire::test(ViewEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->assertOk()
        ->assertSee('auth.welcome');

    Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$this->v1, $this->v2])
        ->mountAction(TestAction::make('preview')->table($this->v2))
        ->assertMountedActionModalSee(['Welcome v2', 'Sample values', 'Variable tags', 'data-mail-builder-variable'])
        ->assertMountedActionModalDontSee([$this->v2->content_hash, 'auth.welcome', 'Plain text', 'Open in a new tab']);
});

it('marks the live version in the versions table and keeps the hash out of it', function () {
    app(TemplateVersions::class)->publish('auth.welcome', 2, $this->v2->content_hash);
    $this->template->refresh();

    Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class])
        ->assertTableColumnStateSet('status', 'Live', $this->v2)
        ->assertTableColumnStateSet('status', 'Draft', $this->v1)
        ->assertTableColumnExists('note')
        ->assertTableColumnExists('created_at')
        ->assertTableColumnDoesNotExist('content_hash')
        ->assertTableColumnDoesNotExist('published_at');
});

it('publishes a version and rolls back to an older one from the admin', function () {
    $manager = Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class]);

    $manager->callAction(TestAction::make('publish')->table($this->v2))->assertHasNoActionErrors();
    expect(MailBuilder::published('auth.welcome')->number)->toBe(2);

    $manager->assertActionHidden(TestAction::make('publish')->table($this->v2))
        ->callAction(TestAction::make('publish')->table($this->v1));

    expect(MailBuilder::published('auth.welcome')->number)->toBe(1);
});

it('keeps publishing behind the publishEmailTemplate gate', function () {
    $this->actingAs(User::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => bcrypt('password')]));
    $manager = Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class]);

    $manager->assertActionHidden(TestAction::make('publish')->table($this->v2))
        ->call('mountAction', 'publish', [], ['table' => true, 'recordKey' => $this->v2->getKey()])
        ->call('callMountedAction');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('denies publishing when the app defines no gate', function () {
    config()->set('filament-mail-builder.authorization.publish', 'undefinedAbility');
    $manager = Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class]);

    $manager->assertActionHidden(TestAction::make('publish')->table($this->v2));

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('sandboxes the preview iframe so email scripts cannot run in the admin', function () {
    $mode = ['subject' => 'Hi', 'html' => '<html><body><script>alert(1)</script></body></html>'];
    $html = view('filament-mail-builder::filament.preview', [
        'modes' => ['highlighted' => $mode, 'raw' => $mode],
    ])->render();

    expect($html)->toContain('sandbox="allow-same-origin"')
        ->and($html)->not->toContain('allow-scripts');
});

it('shows a version of a key the app no longer registers with its tags and no empty highlights', function () {
    config()->set('filament-mail-builder.templates', []);

    $modal = Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class])
        ->mountAction(TestAction::make('preview')->table($this->v2));
    $html = str_replace(['\\\\u003E', '\\\\u003C', '\\\\\\/'], ['>', '<', '/'], (fn (): string => $this->getMountedActionModalHtml())->call($modal));

    expect($html)->toContain('>{{ first_name }}</span>')
        ->and($html)->not->toContain('></span>');
});

it('previews in the admin without caching a shareable copy of the email', function () {
    $this->mock(PreviewLinks::class)->shouldNotReceive('create');

    Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $this->template, 'pageClass' => ViewEmailTemplate::class])
        ->mountAction(TestAction::make('preview')->table($this->v2))
        ->assertMountedActionModalSee(['Sample values', 'Variable tags']);
});
