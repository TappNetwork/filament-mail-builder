<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Workbench\App\Mail\WelcomeEmail;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config()->set('filament-mail-builder.templates', [WelcomeEmail::class]);
    }

    public function boot(): void
    {
        //
    }
}
