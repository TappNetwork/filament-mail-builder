<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Linting\HtmlLinter;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Tools\DeleteTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PublishTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\UnpublishTemplateTool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Templates\SavedVersion;
use Tapp\FilamentMailBuilder\Templates\TemplateDefinition;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Tapp\FilamentMailBuilder\Tests\Fixtures\TokenUser;

function saveVersion(string $subject): void
{
    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => $subject, 'html' => welcomeHtml()])->assertOk();
}

function publisher(array $abilities = ['unpublish-template-tool', 'publish-template-tool', 'delete-template-tool', 'mail-builder:publish']): TokenUser
{
    $user = TokenUser::query()->create(['name' => 'Publisher', 'email' => 'p'.uniqid().'@example.com', 'password' => 'x']);
    $user->abilities = $abilities;

    return $user;
}

it('creates, reads, updates and deletes a template through mcp', function () {
    saveVersion('Welcome v1');
    saveVersion('Welcome v2');

    MailBuilderServer::tool(GetTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertOk()
        ->assertStructuredContentPath('subject', 'Welcome v1')
        ->assertStructuredContentPath('history.0.version', 2);

    MailBuilderServer::tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 2])
        ->assertOk()
        ->assertStructuredContentPath('deleted', 'version')
        ->assertStructuredContentPath('remaining_versions', 1);

    MailBuilderServer::tool(GetTemplateTool::class, ['key' => 'auth.welcome', 'version' => 2])
        ->assertHasErrors(['has no version 2']);

    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertOk()
        ->assertStructuredContentPath('deleted', 'template');

    expect(EmailTemplate::query()->count())->toBe(0)
        ->and(EmailTemplateVersion::query()->count())->toBe(0);

    MailBuilderServer::tool(GetTemplateTool::class, ['key' => 'auth.welcome'])->assertHasErrors(['no saved versions yet']);
    MailBuilderServer::tool(GetGuideTool::class, ['key' => 'auth.welcome'])
        ->assertStructuredContentPath('templates.0.latest', null);
});

it('lets a deleted template be created again from scratch', function () {
    saveVersion('Welcome v1');
    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])->assertOk();

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome again', 'html' => welcomeHtml()])
        ->assertOk()
        ->assertStructuredContentPath('version', 1)
        ->assertStructuredContentPath('created', true);
});

it('removes the template when its last version is deleted one by one', function () {
    saveVersion('Welcome v1');

    MailBuilderServer::tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertOk()
        ->assertStructuredContentPath('remaining_versions', 0);

    expect(EmailTemplate::query()->count())->toBe(0);
});

it('refuses to delete the live version or a live template and keeps it sending', function () {
    saveVersion('Welcome v1');
    saveVersion('Welcome v2');
    $live = app(TemplateVersions::class)->find('auth.welcome', 1);
    app(TemplateVersions::class)->publish('auth.welcome', 1, $live->content_hash);

    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])->assertHasErrors(['is live']);
    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])->assertHasErrors(['is live. Unpublish it first']);

    expect(MailBuilder::published('auth.welcome')->number)->toBe(1)
        ->and(EmailTemplateVersion::query()->count())->toBe(2);

    MailBuilderServer::tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 2])->assertOk();
    expect(MailBuilder::published('auth.welcome')->number)->toBe(1);
});

it('refuses to delete what does not exist', function () {
    saveVersion('Welcome v1');

    MailBuilderServer::tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 9])->assertHasErrors(['has no version 9']);
    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.nope'])->assertHasErrors(['has no saved versions']);
});

it('unpublishes so the app stops sending, and keeps every version', function () {
    saveVersion('Welcome v1');
    $version = app(TemplateVersions::class)->find('auth.welcome', 1);
    app(TemplateVersions::class)->publish('auth.welcome', 1, $version->content_hash);
    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();

    MailBuilderServer::actingAs(publisher())->tool(UnpublishTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertOk()
        ->assertStructuredContentPath('status', 'unpublished')
        ->assertStructuredContentPath('previously_published_version', 1);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse()
        ->and(EmailTemplateVersion::query()->count())->toBe(1);

    MailBuilderServer::actingAs(publisher())->tool(UnpublishTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertOk()
        ->assertStructuredContentPath('previously_published_version', null);

    MailBuilderServer::actingAs(publisher())->tool(PublishTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $version->content_hash])->assertOk();
    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();
});

it('lets an unpublished template be deleted', function () {
    saveVersion('Welcome v1');
    $version = app(TemplateVersions::class)->find('auth.welcome', 1);
    app(TemplateVersions::class)->publish('auth.welcome', 1, $version->content_hash);

    MailBuilderServer::actingAs(publisher())->tool(UnpublishTemplateTool::class, ['key' => 'auth.welcome'])->assertOk();
    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])->assertOk();

    expect(EmailTemplate::query()->count())->toBe(0);
});

it('refuses to unpublish an unknown template', function () {
    MailBuilderServer::actingAs(publisher())->tool(UnpublishTemplateTool::class, ['key' => 'auth.nope'])->assertHasErrors(['has no saved versions']);
});

it('refuses to unpublish without a token that carries mail-builder:publish', function (array $abilities) {
    saveVersion('Welcome v1');
    $version = app(TemplateVersions::class)->find('auth.welcome', 1);
    app(TemplateVersions::class)->publish('auth.welcome', 1, $version->content_hash);

    MailBuilderServer::actingAs(publisher($abilities))->tool(UnpublishTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertHasErrors(['needs the mail-builder:publish ability']);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();
})->with([
    'wildcard' => [['*']],
    'tool name only' => [['unpublish-template-tool']],
]);

it('refuses to unpublish when the request has no access token', function () {
    saveVersion('Welcome v1');
    $version = app(TemplateVersions::class)->find('auth.welcome', 1);
    app(TemplateVersions::class)->publish('auth.welcome', 1, $version->content_hash);

    MailBuilderServer::tool(UnpublishTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertHasErrors(['needs a Sanctum token']);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();
});

function designer(): TokenUser
{
    return publisher(['get-template-tool', 'save-template-tool', 'delete-template-tool']);
}

it('lets a designer delete a version that was never published', function () {
    saveVersion('Welcome v1');
    saveVersion('Welcome v2');

    MailBuilderServer::actingAs(designer())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 2])
        ->assertOk()
        ->assertStructuredContentPath('remaining_versions', 1);
});

it('needs the publish ability to delete a version that was ever published', function () {
    saveVersion('Welcome v1');
    saveVersion('Welcome v2');
    $versions = app(TemplateVersions::class);
    $versions->publish('auth.welcome', 1, $versions->find('auth.welcome', 1)->content_hash);
    $versions->publish('auth.welcome', 2, $versions->find('auth.welcome', 2)->content_hash);

    MailBuilderServer::tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertHasErrors(['Deleting a version that was published needs a Sanctum token']);
    MailBuilderServer::actingAs(designer())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])
        ->assertHasErrors(['This token cannot delete a version that was published. It needs the mail-builder:publish ability.']);
    expect(EmailTemplateVersion::query()->count())->toBe(2);

    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome', 'version' => 1])->assertOk();
    expect(EmailTemplateVersion::query()->pluck('number')->all())->toBe([2]);
});

it('needs the publish ability to delete a whole template', function () {
    saveVersion('Welcome v1');

    MailBuilderServer::actingAs(designer())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])
        ->assertHasErrors(['This token cannot delete a whole template. It needs the mail-builder:publish ability.']);
    expect(EmailTemplate::query()->count())->toBe(1);

    MailBuilderServer::actingAs(publisher())->tool(DeleteTemplateTool::class, ['key' => 'auth.welcome'])->assertOk();
    expect(EmailTemplate::query()->count())->toBe(0);
});

it('saves again when a delete removed the template mid-save', function () {
    app()->instance(TemplateVersions::class, new class(app(TemplateRegistry::class), app(HtmlLinter::class)) extends TemplateVersions
    {
        public int $calls = 0;

        protected function store(TemplateDefinition $definition, string $subject, string $html, string $hash, ?string $note, ?int $createdById, array $warnings): ?SavedVersion
        {
            return ++$this->calls === 1 ? null : parent::store($definition, $subject, $html, $hash, $note, $createdById, $warnings);
        }
    });

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome', 'html' => welcomeHtml()])
        ->assertOk()
        ->assertStructuredContentPath('version', 1);
});

function failingStore(Throwable $failure): void
{
    app()->instance(TemplateVersions::class, new class(app(TemplateRegistry::class), app(HtmlLinter::class), $failure) extends TemplateVersions
    {
        public function __construct(TemplateRegistry $registry, HtmlLinter $linter, private Throwable $failure)
        {
            parent::__construct($registry, $linter);
        }

        protected function store(TemplateDefinition $definition, string $subject, string $html, string $hash, ?string $note, ?int $createdById, array $warnings): ?SavedVersion
        {
            throw $this->failure;
        }
    });
}

it('returns a tool error when a save keeps losing races', function () {
    failingStore(new UniqueConstraintViolationException('sqlite', 'insert', [], new PDOException('unique')));

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome', 'html' => welcomeHtml()])
        ->assertHasErrors(['is being changed by another request']);

    expect(EmailTemplateVersion::query()->count())->toBe(0);
});

it('returns a tool error instead of a raw database exception', function () {
    failingStore(new QueryException('sqlite', 'insert', [], new PDOException('locked')));

    MailBuilderServer::tool(SaveTemplateTool::class, ['key' => 'auth.welcome', 'subject' => 'Welcome', 'html' => welcomeHtml()])
        ->assertHasErrors(['The database refused the write'])
        ->assertDontSee('insert');
});
