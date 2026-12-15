<?php

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Editing\BlockKind;
use Tapp\FilamentMailBuilder\Editing\ContentBlocks;
use Tapp\FilamentMailBuilder\Editing\TextRegions;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\EditEmailTemplateText;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Preview\PreviewFrame;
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
        $edits = collect($regions)->mapWithKeys(fn ($r) => [$r->key => '<p>  '.substr(TextRegions::toEditor($r->inner, VARS), 3, -4).' </p>'])->all();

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

    it('hands the editor a paragraph so libxml 2.14 and later still get a block at the document root', function () {
        expect(TextRegions::toEditor('Hi '.'{{ company }}'.' &amp; bye', VARS))->toBe('<p>Hi '.chip('company').' &amp; bye</p>')
            ->and(TextRegions::toEditor('No variables', VARS))->toBe('<p>No variables</p>');
    });

    it('keeps a button label free of links', function () {
        expect(TextRegions::fromEditor('<p><a href="https://x.com">Go</a> now</p>', VARS, allowLinks: false))->toBe('Go now');
    });
});

/** Page items for every original block, in order, with the given changes. */
function items(string $html, array $vars = VARS): array
{
    return array_map(fn ($b, $i) => ['kind' => $b->kind, 'source' => $i, 'text' => TextRegions::toEditor($b->text, $vars), 'href' => $b->link()], ContentBlocks::find($html)->blocks, array_keys(ContentBlocks::find($html)->blocks));
}

describe('content blocks', function () {
    it('finds the heading, paragraph and button run and leaves the preheader, logo and footer out', function () {
        $list = ContentBlocks::find(welcomeSource());

        expect(array_map(fn ($b) => $b->kind, $list->blocks))->toBe([BlockKind::Heading, BlockKind::Paragraph, BlockKind::Button])
            ->and($list->blocks[2]->link())->toBe('{{ action_url }}')
            ->and(substr(welcomeSource(), $list->start, $list->end - $list->start))->not->toContain('theme.logo')->not->toContain('theme.footer');
    });

    it('writes back the same bytes when nothing changed', function () {
        $html = welcomeSource();

        expect(ContentBlocks::apply($html, ContentBlocks::find($html), items($html), VARS))->toBe($html);
    });

    it('moves, adds and deletes blocks and keeps every byte outside the list', function () {
        $html = welcomeSource();
        $list = ContentBlocks::find($html);
        [$heading, $paragraph, $button] = items($html);
        $new = [
            $button,
            ['kind' => BlockKind::Paragraph, 'source' => null, 'text' => '<p>Questions? Reply to this email.</p>', 'href' => null],
            $heading,
        ];

        $out = ContentBlocks::apply($html, $list, $new, VARS);
        $tail = strlen($html) - $list->end;

        expect(substr($out, 0, $list->start))->toBe(substr($html, 0, $list->start))
            ->and(substr($out, -$tail))->toBe(substr($html, -$tail))
            ->and($out)->not->toContain('Welcome to {{ company }}. Your account is ready.')
            ->and($out)->toContain('<p style="margin:0 0 24px;">Questions? Reply to this email.</p>')
            ->and(strpos($out, 'Open your account'))->toBeLessThan(strpos($out, 'Hello {{ first_name }}'));
    });

    it('puts a paragraph-sized spacer after a button when a block follows it, and finds the list again', function () {
        $html = welcomeSource();
        $list = ContentBlocks::find($html);
        [$heading, $paragraph, $button] = items($html);
        $second = ['kind' => BlockKind::Button, 'source' => null, 'text' => '<p>Second</p>', 'href' => 'https://example.com/2'];

        $out = ContentBlocks::apply($html, $list, [$heading, $paragraph, $button, $second, $paragraph], VARS);
        $spacer = '<table role="presentation" data-mb-spacer="" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="height:24px;line-height:24px;font-size:24px;">&nbsp;</td></tr></table>';
        $again = ContentBlocks::find($out);

        expect(substr_count($out, $spacer))->toBe(2)
            ->and(array_map(fn ($b) => $b->kind, $again->blocks))->toBe([BlockKind::Heading, BlockKind::Paragraph, BlockKind::Button, BlockKind::Button, BlockKind::Paragraph])
            ->and(ContentBlocks::apply($out, $again, items($out), VARS))->toBe($out);

        [$h, $pa, $b1, $b2] = items($out);
        expect(substr_count(ContentBlocks::apply($out, $again, [$b2, $h, $pa, $b1], VARS), 'data-mb-spacer'))->toBe(1);
    });

    it('copies the theme button markup for a new button when the template has none', function () {
        $html = str_replace(substr(welcomeSource(), strpos(welcomeSource(), '<table role="presentation" cellpadding'), strpos(welcomeSource(), '</table>', strpos(welcomeSource(), '<table role="presentation" cellpadding')) + 8 - strpos(welcomeSource(), '<table role="presentation" cellpadding')), '', welcomeSource());
        $list = ContentBlocks::find($html);
        $out = ContentBlocks::apply($html, $list, [...items($html), ['kind' => BlockKind::Button, 'source' => null, 'text' => '<p>Go</p>', 'href' => 'https://example.com/a?b=1&c=2']], VARS);

        expect(count($list->blocks))->toBe(2)
            ->and($out)->toContain('{{ theme.button_background }}')
            ->and($out)->toContain('<a href="https://example.com/a?b=1&amp;c=2" style="display:inline-block;padding:12px 24px;color:{{ theme.button_text }};');
    });

    it('accepts only http(s) links or a declared variable for a button', function (string $input, ?string $expected) {
        expect(ContentBlocks::href($input, VARS))->toBe($expected);
    })->with([
        'https' => ['https://example.com/x', 'https://example.com/x'],
        'http' => [' http://example.com ', 'http://example.com'],
        'variable' => ['{{action_url}}', '{{ action_url }}'],
        'undeclared variable' => ['{{ ssn }}', null],
        'javascript' => ['javascript:alert(1)', null],
        'mailto' => ['mailto:a@b.com', null],
        'relative' => ['/forms/a.pdf', null],
        'quote' => ['https://a.com/"onmouseover=x', null],
        'empty' => ['', null],
    ]);

    it('leaves templates whose agent marked editable text to the text fields', function () {
        expect(ContentBlocks::find(str_replace('<p style="margin:0 0 24px;">', '<p data-mb-editable="intro" style="margin:0 0 24px;">', welcomeSource())))->toBeNull();
    });
});

describe('preview frame', function () {
    it('opens links in a new tab by adding a base target to the frame copy only', function (string $html, string $expected) {
        expect(PreviewFrame::linksOpenInNewTab($html))->toBe($expected);
    })->with([
        'head' => ['<html><head><title>x</title></head><body><a href="/a">a</a></body></html>', '<html><head><base target="_blank"><title>x</title></head><body><a href="/a">a</a></body></html>'],
        'head with attributes' => ['<HTML><HEAD lang="en"><meta charset="utf-8"></HEAD></HTML>', '<HTML><HEAD lang="en"><base target="_blank"><meta charset="utf-8"></HEAD></HTML>'],
        'html without head' => ['<html lang="en"><body>x</body></html>', '<html lang="en"><head><base target="_blank"></head><body>x</body></html>'],
        'fragment' => ['<p>x</p>', '<base target="_blank"><p>x</p>'],
    ]);
});

describe('Edit text page', function () {
    beforeEach(function () {
        $this->actingAs(User::query()->create(['name' => 'Casey Admin', 'email' => 'casey@example.com', 'password' => 'x']));
        $versions = app(TemplateVersions::class);
        $v1 = $versions->save('auth.welcome', 'Welcome', welcomeSource(), 'Agent design')->version;
        $versions->publish('auth.welcome', 1, $v1->content_hash);
        $this->template = EmailTemplate::query()->where('key', 'auth.welcome')->firstOrFail();
    });

    it('opens every field as a paragraph document with its variables as chips', function () {
        $page = Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()]);

        expect($page->get('data.regions.div-1.content.0.type'))->toBe('paragraph');

        foreach ($page->get('data.blocks') as $block) {
            expect($block['data']['text']['content'][0]['type'])->toBe('paragraph');
        }
    });

    it('calls the variable list Variables and loads the script that makes chips draggable', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->assertSee('Variables')
            ->assertDontSee('Merge tags')
            ->assertSee('draggable-merge-tag.js');
    });

    it('keeps the Variables panel closed until the toolbar button opens it', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->assertSee('activePanel: null', false)
            ->assertDontSee("activePanel: 'mergeTags'", false);
    });

    it('opens preview links in a new tab', function () {
        Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()])
            ->assertSee('allow-popups-to-escape-sandbox', false)
            ->assertSee('&lt;base target=&quot;_blank&quot;&gt;', false);
    });

    it('saves edited text and a moved variable as a new draft and leaves the live version alone', function () {
        $page = Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()]);
        $paragraph = array_keys($page->get('data.blocks'))[1];
        $page->set("data.blocks.{$paragraph}.data.text", '<p>Your account is ready, '.chip('company').' welcomes you.</p>')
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
        $page = Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()]);
        $page->set('data.regions.div-1', '<p>Your number is {{ ssn }}</p>')
            ->call('save')
            ->assertSee('Not saved. Fix these first:')
            ->assertSee('ssn');

        expect(app(TemplateVersions::class)->find('auth.welcome', 2))->toBeNull();
    });

    it('saves added, moved and deleted blocks with button links as a Blocks draft', function () {
        $page = Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()]);
        [$heading, $paragraph, $button] = array_keys($blocks = $page->get('data.blocks'));
        $blocks[$button]['data']['href'] = 'https://example.com/start';
        $page->set('data.blocks', [
            $button => $blocks[$button],
            'new-heading' => ['type' => 'heading', 'data' => ['source' => null, 'text' => '<p>Next steps</p>', 'href' => null]],
            $heading => $blocks[$heading],
        ])
            ->call('save')
            ->assertHasNoErrors();

        $draft = app(TemplateVersions::class)->find('auth.welcome', 2);

        expect($draft->note)->toBe('Blocks edited by Casey Admin')
            ->and($draft->html)->toContain('<a href="https://example.com/start"')
            ->and($draft->html)->toContain('<h1 style="margin:0 0 16px;font-size:24px;line-height:32px;">Next steps</h1>')
            ->and($draft->html)->not->toContain('Your account is ready.')
            ->and(strpos($draft->html, 'Open your account'))->toBeLessThan(strpos($draft->html, 'Next steps'))
            ->and($draft->html)->toContain('{{ theme.logo }}')
            ->and($draft->html)->toContain('{{ theme.footer }}');
    });

    it('takes a declared variable as a button link and refuses anything else', function () {
        $page = Livewire::test(EditEmailTemplateText::class, ['record' => $this->template->getRouteKey()]);
        $button = array_keys($page->get('data.blocks'))[2];

        $page->set("data.blocks.{$button}.data.href", 'javascript:alert(1)')
            ->call('save')
            ->assertSee('Button 1 link must be a full http(s) address or one of {{ first_name }}, {{ company }}, {{ action_url }}.');
        expect(app(TemplateVersions::class)->find('auth.welcome', 2))->toBeNull();

        $page->set("data.blocks.{$button}.data.href", '{{ company }}')->call('save');
        expect(app(TemplateVersions::class)->find('auth.welcome', 2)->html)->toContain('<a href="{{ company }}"');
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
