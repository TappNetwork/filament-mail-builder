<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config()->set('filament-mail-builder.templates', [
            'auth.welcome' => [
                'name' => 'Welcome email',
                'description' => 'Sent when an account is created.',
                'variables' => [
                    'first_name' => ['description' => 'Recipient first name', 'sample' => 'Alex'],
                    'company' => ['description' => 'Company name', 'sample' => 'Acme Health'],
                    'action_url' => ['description' => 'Link to the account', 'sample' => 'https://example.com/app'],
                ],
            ],
        ]);
    }

    public function boot(): void
    {
        //
    }
}
