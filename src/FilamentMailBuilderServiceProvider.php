<?php

namespace Tapp\FilamentMailBuilder;

use Illuminate\Support\Facades\File;
use Laravel\Mcp\Facades\Mcp;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;

class FilamentMailBuilderServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-mail-builder';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasRoute('web')
            ->hasMigrations([
                'create_email_templates_table',
                'create_email_template_versions_table',
                'create_mail_builder_themes_table',
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(MailBuilder::class);
        $this->app->singleton(TemplateRegistry::class);
        $this->app->singleton(ThemeRepository::class);
    }

    public function packageBooted(): void
    {
        $this->ensureAiRoutesExist();

        if (config('filament-mail-builder.mcp.register_local', true)) {
            Mcp::local(
                (string) config('filament-mail-builder.mcp.local_name', 'mail-builder'),
                MailBuilderServer::class,
            );
        }
    }

    protected function ensureAiRoutesExist(): void
    {
        $path = base_path('routes/ai.php');

        if (File::exists($path)) {
            return;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, "<?php\n\n// MCP servers are registered by package service providers.\n");
    }
}
