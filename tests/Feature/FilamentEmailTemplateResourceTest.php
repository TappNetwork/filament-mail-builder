<?php

use Livewire\Livewire;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\CreateEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Tests\Fixtures\User;

beforeEach(function () {
    $this->actingAs(User::query()->create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]));
});

it('lists email templates in filament', function () {
    EmailTemplate::factory()->create([
        'key' => 'orders.shipped',
        'name' => 'Order shipped',
    ]);

    Livewire::test(ListEmailTemplates::class)
        ->assertOk()
        ->assertCanSeeTableRecords(EmailTemplate::all());
});

it('creates an email template through the filament resource', function () {
    Livewire::test(CreateEmailTemplate::class)
        ->fillForm([
            'key' => 'auth.reset',
            'name' => 'Password reset',
            'subject' => 'Reset your password, {{ first_name }}',
            'preview_text' => 'Use this link to reset',
            'variables' => [
                ['name' => 'first_name', 'default' => 'friend'],
                ['name' => 'reset_url', 'default' => 'https://example.com/reset'],
            ],
            'blocks' => [
                [
                    'type' => 'heading',
                    'data' => [
                        'text' => 'Reset password',
                        'level' => 1,
                        'align' => 'left',
                    ],
                ],
                [
                    'type' => 'button',
                    'data' => [
                        'label' => 'Reset now',
                        'url' => '{{ reset_url }}',
                        'align' => 'left',
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(EmailTemplate::query()->where('key', 'auth.reset')->exists())->toBeTrue();
});

it('duplicates a template from the edit page', function () {
    $template = EmailTemplate::factory()->create([
        'key' => 'news.weekly',
        'name' => 'Weekly news',
    ]);

    Livewire::test(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->callAction('duplicate')
        ->assertHasNoActionErrors();

    expect(EmailTemplate::query()->where('key', 'news.weekly-copy')->exists())->toBeTrue();
});
