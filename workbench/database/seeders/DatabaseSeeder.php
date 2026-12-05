<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        UserFactory::new()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        EmailTemplate::query()->updateOrCreate(
            ['key' => 'auth.welcome'],
            [
                'name' => 'Welcome email',
                'subject' => 'Welcome, {{ first_name }}',
                'preview_text' => 'Thanks for joining {{ company }}',
                'variables' => [
                    ['name' => 'first_name', 'default' => 'friend'],
                    ['name' => 'company', 'default' => 'DE Health Force'],
                    ['name' => 'unsubscribe_url', 'default' => 'https://example.com/unsubscribe'],
                ],
                'blocks' => [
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
                            'html' => '<p>Welcome to {{ company }}. Your registry account is ready.</p>',
                            'align' => 'left',
                        ],
                    ],
                    [
                        'type' => 'button',
                        'data' => [
                            'label' => 'Open the registry',
                            'url' => 'https://example.com/app',
                            'align' => 'left',
                        ],
                    ],
                    [
                        'type' => 'divider',
                        'data' => [
                            'color' => '#d4d4d8',
                        ],
                    ],
                    [
                        'type' => 'footer',
                        'data' => [
                            'html' => '<p>{{ company }} · <a href="{{ unsubscribe_url }}">Unsubscribe</a></p>',
                            'align' => 'center',
                        ],
                    ],
                ],
            ]
        );
    }
}
