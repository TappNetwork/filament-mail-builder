<?php

namespace Tapp\FilamentMailBuilder\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

/**
 * @extends Factory<EmailTemplate>
 */
class EmailTemplateFactory extends Factory
{
    protected $model = EmailTemplate::class;

    public function definition(): array
    {
        return [
            'key' => 'welcome.'.fake()->unique()->slug(2),
            'name' => 'Welcome email',
            'subject' => 'Welcome, {{ first_name }}',
            'preview_text' => 'Thanks for joining {{ company }}',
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
                        'html' => '<p>Welcome to {{ company }}. We are glad you are here.</p>',
                        'align' => 'left',
                    ],
                ],
                [
                    'type' => 'button',
                    'data' => [
                        'label' => 'Get started',
                        'url' => 'https://example.com/start',
                        'align' => 'left',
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
            'variables' => [
                ['name' => 'first_name', 'default' => 'friend'],
                ['name' => 'company', 'default' => 'Our team'],
                ['name' => 'unsubscribe_url', 'default' => 'https://example.com/unsubscribe'],
            ],
        ];
    }
}
