<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Workbench\App\Mail\WelcomeEmail;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config()->set('filament-mail-builder.templates', [WelcomeEmail::class]);
    }

    public function boot(): void
    {
        Mcp::web('/mcp/mail-builder', MailBuilderServer::class)->middleware('auth:sanctum');
    }
}
