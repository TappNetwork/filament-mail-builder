<?php

use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\CreateEmailTemplate;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Tools\CreateTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\UpdateThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ValidateThemeTool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Tests\Fixtures\User;

it('creates templates through mcp and filament then sends filled html and text mail', function () {
    Mail::fake();

    $this->actingAs(User::query()->create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]));

    // No footer block: brand theme footer_html is the single footer (see docs/mcp.md).
    $mcpBlocks = [
        [
            'type' => 'heading',
            'data' => ['text' => 'Welcome {{ first_name }}', 'level' => 1, 'align' => 'left'],
        ],
        [
            'type' => 'text',
            'data' => ['html' => '<p>Thanks for joining {{ company }}.</p>', 'align' => 'left'],
        ],
        [
            'type' => 'button',
            'data' => ['label' => 'Open registry', 'url' => 'https://example.com/app', 'align' => 'left'],
        ],
    ];

    $variables = [
        ['name' => 'first_name', 'default' => 'friend'],
        ['name' => 'company', 'default' => 'Our team'],
        ['name' => 'unsubscribe_url', 'default' => 'https://example.com/unsubscribe'],
    ];

    MailBuilderServer::tool(CreateTemplateTool::class, [
        'key' => 'e2e.mcp',
        'name' => 'E2E MCP template',
        'subject' => 'MCP hello {{ first_name }}',
        'preview_text' => 'Preview for {{ company }}',
        'variables_json' => json_encode($variables),
        'blocks_json' => json_encode($mcpBlocks),
    ])->assertOk();

    Livewire::test(CreateEmailTemplate::class)
        ->fillForm([
            'key' => 'e2e.filament',
            'name' => 'E2E Filament template',
            'subject' => 'Filament hello {{ first_name }}',
            'preview_text' => 'Filament preview {{ company }}',
            'variables' => $variables,
            'blocks' => $mcpBlocks,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(EmailTemplate::query()->where('key', 'e2e.mcp')->exists())->toBeTrue()
        ->and(EmailTemplate::query()->where('key', 'e2e.filament')->exists())->toBeTrue();

    $theme = [
        'content_width' => 580,
        'background_color' => '#eef2ff',
        'body_color' => '#ffffff',
        'text_color' => '#111827',
        'muted_color' => '#6b7280',
        'link_color' => '#be123c',
        'button_background' => '#be123c',
        'button_text' => '#ffffff',
        'font_family' => 'Georgia, serif',
        'font_size' => 17,
        'logo_url' => 'https://cdn.example.com/dehf-logo.png',
        'logo_alt' => 'DE Health Force',
        'logo_width' => 160,
        'footer_html' => '<p>DE Health Force brand footer · <a href="{{ unsubscribe_url }}">Unsubscribe</a></p>',
    ];

    MailBuilderServer::tool(GetThemeTool::class)->assertOk()->assertSee('content_width');

    MailBuilderServer::tool(ValidateThemeTool::class, [
        'theme_json' => json_encode($theme),
    ])->assertOk()->assertSee('"valid": true');

    MailBuilderServer::tool(UpdateThemeTool::class, [
        'theme_json' => json_encode($theme),
    ])->assertOk()->assertSee('#be123c')->assertSee('dehf-logo.png');

    MailBuilderServer::tool(PreviewThemeTool::class, [
        'key' => 'e2e.mcp',
        'sample_data_json' => json_encode([
            'first_name' => 'Taylor',
            'company' => 'DE Health Force',
            'unsubscribe_url' => 'https://example.com/unsub/taylor',
        ]),
    ])
        ->assertOk()
        ->assertSee('#be123c')
        ->assertSee('Georgia, serif')
        ->assertSee('https://cdn.example.com/dehf-logo.png')
        ->assertSee('DE Health Force brand footer');

    $data = [
        'first_name' => 'Taylor',
        'company' => 'DE Health Force',
        'unsubscribe_url' => 'https://example.com/unsub/taylor',
    ];

    MailBuilder::send('e2e.mcp', 'taylor@example.com', $data);
    MailBuilder::send('e2e.filament', 'taylor@example.com', $data);

    Mail::assertSent(TemplateMailable::class, 2);

    Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) {
        if ($mail->template->key !== 'e2e.mcp') {
            return false;
        }

        expect($mail->rendered['subject'])->toBe('MCP hello Taylor')
            ->and($mail->rendered['html'])->toContain('Welcome Taylor')
            ->and($mail->rendered['html'])->toContain('DE Health Force')
            ->and($mail->rendered['html'])->toContain('https://example.com/unsub/taylor')
            ->and($mail->rendered['html'])->toContain('#be123c')
            ->and($mail->rendered['html'])->toContain('Georgia, serif')
            ->and($mail->rendered['html'])->toContain('https://cdn.example.com/dehf-logo.png')
            ->and($mail->rendered['html'])->toContain('width="580"')
            ->and($mail->rendered['html'])->toContain('DE Health Force brand footer')
            ->and(substr_count($mail->rendered['html'], 'DE Health Force brand footer'))->toBe(1)
            ->and($mail->rendered['text'])->toContain('Taylor')
            ->and($mail->rendered['text'])->toContain('Open registry');

        return true;
    });

    Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) {
        if ($mail->template->key !== 'e2e.filament') {
            return false;
        }

        expect($mail->rendered['subject'])->toBe('Filament hello Taylor')
            ->and($mail->rendered['html'])->toContain('Welcome Taylor')
            ->and($mail->rendered['html'])->toContain('#be123c')
            ->and($mail->rendered['text'])->toContain('DE Health Force');

        return true;
    });
});
