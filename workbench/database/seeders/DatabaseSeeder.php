<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    public function run(TemplateVersions $versions): void
    {
        UserFactory::new()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $saved = $versions->save(
            'auth.welcome',
            'Welcome, {{ first_name }}',
            (string) file_get_contents(__DIR__.'/../../../tests/Fixtures/emails/welcome.html'),
            'Initial design',
        );

        $versions->publish('auth.welcome', $saved->version->number, $saved->version->content_hash);

        $versions->save(
            'auth.welcome',
            'Welcome to {{ company }}, {{ first_name }}',
            (string) file_get_contents(__DIR__.'/../../../tests/Fixtures/emails/welcome.html'),
            'Draft with a new subject',
        );
    }
}
