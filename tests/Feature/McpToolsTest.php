<?php

use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Mcp\Resources\BlockModelResource;
use Tapp\FilamentMailBuilder\Mcp\Tools\CreateTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ListTemplatesTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ReadTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ValidateTemplateTool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

it('exposes the block model resource to agents', function () {
    MailBuilderServer::resource(BlockModelResource::class)
        ->assertOk()
        ->assertSee('email-safe')
        ->assertSee('heading');
});

it('creates reads lists validates and previews templates through mcp tools', function () {
    $blocks = [
        [
            'type' => 'heading',
            'data' => [
                'text' => 'Hello {{ first_name }}',
                'level' => 1,
                'align' => 'left',
            ],
        ],
        [
            'type' => 'text',
            'data' => [
                'html' => '<p>Your seat at {{ company }} is ready.</p>',
                'align' => 'left',
            ],
        ],
    ];

    $variables = [
        ['name' => 'first_name', 'default' => 'friend'],
        ['name' => 'company', 'default' => 'Registry'],
    ];

    MailBuilderServer::tool(ValidateTemplateTool::class, [
        'key' => 'mcp.welcome',
        'name' => 'MCP welcome',
        'subject' => 'Welcome {{ first_name }}',
        'variables_json' => json_encode($variables),
        'blocks_json' => json_encode($blocks),
    ])->assertOk()->assertSee('"valid": true');

    MailBuilderServer::tool(CreateTemplateTool::class, [
        'key' => 'mcp.welcome',
        'name' => 'MCP welcome',
        'subject' => 'Welcome {{ first_name }}',
        'preview_text' => 'Hello from {{ company }}',
        'variables_json' => json_encode($variables),
        'blocks_json' => json_encode($blocks),
    ])->assertOk()->assertSee('mcp.welcome');

    expect(EmailTemplate::query()->where('key', 'mcp.welcome')->exists())->toBeTrue();

    MailBuilderServer::tool(ListTemplatesTool::class, ['search' => 'mcp'])
        ->assertOk()
        ->assertSee('mcp.welcome');

    MailBuilderServer::tool(ReadTemplateTool::class, ['key' => 'mcp.welcome'])
        ->assertOk()
        ->assertSee('Your seat at {{ company }}');

    MailBuilderServer::tool(PreviewTemplateTool::class, [
        'key' => 'mcp.welcome',
        'sample_data_json' => json_encode([
            'first_name' => 'Sam',
            'company' => 'Health Force',
        ]),
    ])
        ->assertOk()
        ->assertSee('Welcome Sam')
        ->assertSee('Hello Sam')
        ->assertSee('Health Force');
});
