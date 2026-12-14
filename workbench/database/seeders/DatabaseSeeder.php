<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    public function run(TemplateVersions $versions, ThemeRepository $themes): void
    {
        if (User::query()->where('email', 'admin@example.com')->exists()) {
            return;
        }

        UserFactory::new()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $themes->update(['footer_html' => '<p style="margin:0;">Sent by Acme Health. Reply to this email with questions.</p>']);

        $html = (string) file_get_contents(__DIR__.'/../../../tests/Fixtures/emails/welcome-themed.html');

        $saved = $versions->save('auth.welcome', 'Welcome, {{ first_name }}', $html, 'Initial design, follows the brand theme');

        $versions->publish('auth.welcome', $saved->version->number, $saved->version->content_hash);

        $versions->save('auth.welcome', 'Welcome to {{ company }}, {{ first_name }}', $html, 'Draft with a new subject');
    }
}
