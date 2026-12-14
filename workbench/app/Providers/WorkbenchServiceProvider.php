<?php

namespace Workbench\App\Providers;

use Illuminate\Support\Facades\URL;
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
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Mcp::web('/mcp/mail-builder', MailBuilderServer::class)->middleware('auth:sanctum');
    }
}
