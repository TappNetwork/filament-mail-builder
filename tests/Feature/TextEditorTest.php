<?php

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Editing\TextRegions;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\EditEmailTemplateText;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Workbench\App\Models\User;

const VARS = ['first_name', 'company', 'action_url'];

function welcomeSource(): string
{
    return (string) file_get_contents(__DIR__.'/../Fixtures/emails/welcome-themed.html');
}

function chip(string $name): string
{
    return '<span data-type="mergeTag" data-id="'.$name.'"></span>';
}

/** Byte-for-byte equal outside [start, end) of the original. */
function sameOutside(string $before, string $after, int $start, int $end): bool
{
    $tail = strlen($before) - $end;

    return substr($after, 0, $start) === substr($before, 0, $start) && substr($after, -$tail) === substr($before, -$tail);
}

describe('text regions', function () {
    it('finds the text blocks of an unmarked template and leaves theme tags out', function () {
        $regions = TextRegions::find(welcomeSource());

        expect(array_map(fn ($r) => $r->key, $regions))->toBe(['div-1', 'h1-1', 'p-1', 'a-1'])
            ->and(collect($regions)->firstWhere('key', 'a-1')->inner)->toBe('Open your account');
    });

    it('uses only marked blocks when the agent marked any', function () {
        $html = str_replace('<p style="margin:0 0 24px;">', '<p data-mb-editable="intro" style="margin:0 0 24px;">', welcomeSource());

        expect(array_map(fn ($r) => [$r->key, $r->label], TextRegions::find($html)))->toBe([['intro', 'Intro']]);
    });

    it('changes only the edited text and keeps every other byte', function () {
        $html = welcomeSource();
        $regions = TextRegions::find($html);
        $p = collect($regions)->firstWhere('key', 'p-1');
        $edits = collect($regions)->mapWithKeys(fn ($r) => [$r->key => TextRegions::toEditor($r->inner, VARS)])->all();
        $edits['p-1'] = '<p>Thanks for joining '.chip('company').', '.chip('first_name').'.</p>';

        $out = TextRegions::apply($html, $regions, $edits, VARS);

        expect(sameOutside($html, $out, $p->start, $p->end))->toBeTrue()
            ->and(substr($out, $p->start, strlen($out) - strlen($html) + $p->end - $p->start))->toBe('Thanks for joining {{ company }}, {{ first_name }}.');
    });

    it('leaves the source untouched when nothing changed, even if the editor reformats', function () {
        $html = welcomeSource();
        $regions = TextRegions::find($html);
        $edits = collect($regions)->mapWithKeys(fn ($r) => [$r->key => '<p>  '.TextRegions::toEditor($r->inner, VARS).' </p>'])->all();

        expect(TextRegions::apply($html, $regions, $edits, VARS))->toBe($html);
    });

    it('strips markup the editor must not inject', function (string $input, string $expected) {
        expect(TextRegions::fromEditor($input, VARS))->toBe($expected);
    })->with([
        'script' => ['<p>Hi<script>alert(1)</script></p>', 'Hi'],
        'event handler' => ['<p><strong onclick="x()">Hi</strong><img src=x onerror=alert(1)></p>', '<strong>Hi</strong>'],
        'escaped tags stay text' => ['<p>&lt;b&gt;bold&lt;/b&gt;</p>', '&lt;b&gt;bold&lt;/b&gt;'],
        'javascript link' => ['<p><a href="javascript:alert(1)">x</a></p>', 'x'],
        'quote in href' => ['<p><a href="https://a.com/&quot;onmouseover=x">x</a></p>', 'x'],
        'styles and layout' => ['<p style="color:red"><table><tr><td>cell</td></tr></table></p>', 'cell'],
        'undeclared variable chip' => ['<p>Hi '.chip('ssn').'</p>', 'Hi'],
        'safe link and variable link' => ['<p><a href="https://example.com" target="_blank">a</a> <a href="{{ action_url }}">b</a></p>', '<a href="https://example.com">a</a> <a href="{{ action_url }}">b</a>'],
        'paragraphs become line breaks' => ['<p>one</p><p>two</p>', 'one<br>two'],
    ]);

    it('keeps a button label free of links', function () {
        expect(TextRegions::fromEditor('<p><a href="https://x.com">Go</a> now</p>', VARS, allowLinks: false))->toBe('Go now');
    });
});

describe('Edit text page', function () {
    beforeEach(function () {
        $this->actingAs(User::query()->create(['name' => 'Casey Admin', 'email' => 'casey@example.com', 'password' => 'x']));
        $versions = app(TemplateVersions::class);
        $v1 = $versions->save('auth.welcome', 'Welcome', welcomeSource(), 'Agent design')->version;
        $versions->publish('auth.welcome', 1, $v1->content_hash);
        $this->template = EmailTemplate::query()->where('key', 'auth.welcome')->firstOrFail();
    });

    it('saves edited text and a moved variable as a new draft and leaves the live version alone', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->set('data.regions.p-1', '<p>Your account is ready, '.chip('company').' welcomes you.</p>')
            ->call('save')
            ->assertHasNoErrors();

        $versions = app(TemplateVersions::class);
        $draft = $versions->find('auth.welcome', 2);

        expect($draft->note)->toBe('Text edited by Casey Admin')
            ->and($draft->html)->toContain('>Your account is ready, {{ company }} welcomes you.</p>')
            ->and($draft->html)->toContain('{{ theme.footer }}')
            ->and($versions->published('auth.welcome')->number)->toBe(1);
    });

    it('shows lint errors inline and saves nothing', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->set('data.regions.p-1', '<p>Your number is {{ ssn }}</p>')
            ->call('save')
            ->assertSee('Not saved. Fix these first:')
            ->assertSee('ssn');

        expect(app(TemplateVersions::class)->find('auth.welcome', 2))->toBeNull();
    });

    it('says when nothing changed', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->call('save')
            ->assertNotified('No text changed');

        expect(app(TemplateVersions::class)->find('auth.welcome', 2))->toBeNull();
    });

    it('is closed when the edit gate refuses', function () {
        Gate::define('edit-mail', fn () => false);
        config()->set('filament-mail-builder.authorization.edit', 'edit-mail');

        $this->get(EditEmailTemplateText::getUrl(['record' => $this->template]))->assertForbidden();
    });

    it('publishes the draft only when the publish gate allows', function () {
        app(TemplateVersions::class)->save('auth.welcome', 'Welcome v2', welcomeSource(), 'Draft');

        Livewire::test(ViewEmailTemplate::class, ['record' => $this->template->getRouteKey()])->assertActionHidden('publishDraft');

        Gate::define('publish-mail', fn () => true);
        config()->set('filament-mail-builder.authorization.publish', 'publish-mail');

        Livewire::test(ViewEmailTemplate::class, ['record' => $this->template->getRouteKey()])
            ->assertActionVisible('publishDraft')
            ->callAction('publishDraft');

        expect(app(TemplateVersions::class)->published('auth.welcome')->number)->toBe(2);
    });
});
