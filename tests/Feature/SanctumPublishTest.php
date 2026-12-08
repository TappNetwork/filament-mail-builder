<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Facades\Mcp;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Tapp\FilamentMailBuilder\Tests\Fixtures\SanctumUser;

beforeEach(function () {
    Route::middleware('auth:sanctum')->group(fn () => Mcp::web('/mcp/mail-builder', MailBuilderServer::class));

    $this->version = app(TemplateVersions::class)->save('auth.welcome', 'Welcome', welcomeHtml())->version;
    $this->user = SanctumUser::query()->create(['name' => 'Agent', 'email' => 'agent@example.com', 'password' => 'x']);
});

function publishOverHttp(string $token, string $hash): TestResponse
{
    return test()->postJson('/mcp/mail-builder', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'publish-template-tool', 'arguments' => ['key' => 'auth.welcome', 'version' => 1, 'content_hash' => $hash]],
    ], ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json, text/event-stream']);
}

it('publishes over HTTP with a real Sanctum token that carries mail-builder:publish', function () {
    $token = $this->user->createToken('publisher', ['publish-template-tool', 'mail-builder:publish'])->plainTextToken;

    publishOverHttp($token, $this->version->content_hash)
        ->assertOk()
        ->assertJsonPath('result.structuredContent.status', 'published');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeTrue();
});

it('does not let a wildcard or tool-name token publish over HTTP', function (array $abilities) {
    $token = $this->user->createToken('designer', $abilities)->plainTextToken;

    publishOverHttp($token, $this->version->content_hash)
        ->assertOk()
        ->assertJsonPath('result.isError', true);

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
})->with([
    'wildcard' => [['*']],
    'tool name only' => [['publish-template-tool']],
]);
