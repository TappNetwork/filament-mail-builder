<?php

namespace Workbench\App\Mail;

use Tapp\FilamentMailBuilder\Templates\MailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateVariable;

final readonly class WelcomeEmail implements MailTemplate
{
    public function __construct(
        private string $firstName,
        private string $company,
        private string $actionUrl,
    ) {}

    public static function key(): string
    {
        return 'auth.welcome';
    }

    public static function name(): string
    {
        return 'Welcome email';
    }

    public static function description(): string
    {
        return 'Sent when an account is created.';
    }

    public static function variables(): array
    {
        return [
            'first_name' => new TemplateVariable('Recipient first name', 'Alex'),
            'company' => new TemplateVariable('Company name', 'Acme Health'),
            'action_url' => new TemplateVariable('Link to the account', 'https://example.com/app'),
        ];
    }

    public function data(): array
    {
        return [
            'first_name' => $this->firstName,
            'company' => $this->company,
            'action_url' => $this->actionUrl,
        ];
    }
}
