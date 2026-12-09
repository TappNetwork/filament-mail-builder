<?php

use Tapp\FilamentMailBuilder\Templates\MailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVariable;
use Workbench\App\Mail\WelcomeEmail;

it('builds definitions from the configured template classes', function () {
    $definition = app(TemplateRegistry::class)->get('auth.welcome');

    expect($definition->name)->toBe('Welcome email')
        ->and($definition->description)->toBe('Sent when an account is created.')
        ->and($definition->variables['first_name'])->toEqual(new TemplateVariable('Recipient first name', 'Alex'))
        ->and($definition->sampleData())->toBe(['first_name' => 'Alex', 'company' => 'Acme Health', 'action_url' => 'https://example.com/app']);
});

it('rejects a config entry that is not a MailTemplate class', function () {
    config()->set('filament-mail-builder.templates', [stdClass::class]);

    app(TemplateRegistry::class)->all();
})->throws(InvalidArgumentException::class, 'must be a class that implements');

it('rejects the old array config shape', function () {
    config()->set('filament-mail-builder.templates', ['auth.welcome' => ['name' => 'Welcome']]);

    app(TemplateRegistry::class)->all();
})->throws(InvalidArgumentException::class, 'must be a class that implements');

it('rejects two classes that declare the same key', function () {
    $twin = new class('a', 'b', 'c') implements MailTemplate
    {
        public function __construct(string $a, string $b, string $c) {}

        public static function key(): string
        {
            return 'auth.welcome';
        }

        public static function name(): string
        {
            return 'Twin';
        }

        public static function description(): string
        {
            return '';
        }

        public static function variables(): array
        {
            return [];
        }

        public function data(): array
        {
            return [];
        }
    };
    config()->set('filament-mail-builder.templates', [WelcomeEmail::class, $twin::class]);

    app(TemplateRegistry::class)->all();
})->throws(InvalidArgumentException::class, 'declared by more than one class');
