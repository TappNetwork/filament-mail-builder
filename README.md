# Filament Mail Builder

Open-source Laravel + Filament package for building email templates as **structured blocks** that render to email-safe HTML (tables + inline CSS) and plain text. Includes a Filament resource, a developer send API, and Laravel MCP tools so agents can design templates safely.

> First consumer target: Laravel apps on Filament 5. Workflows / sending orchestration are intentionally out of scope (future package).

## Requirements

- PHP ^8.3
- Laravel ^12 or ^13
- Filament ^5
- `laravel/mcp` ^1

## Installation

```bash
composer require tapp/filament-mail-builder
php artisan vendor:publish --tag="filament-mail-builder-migrations"
php artisan migrate
```

Optional config:

```bash
php artisan vendor:publish --tag="filament-mail-builder-config"
```

Register the plugin on a Filament panel:

```php
use Tapp\FilamentMailBuilder\FilamentMailBuilderPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(FilamentMailBuilderPlugin::make());
}
```

## Send mail from a template key

```php
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

MailBuilder::send('auth.welcome', $user->email, [
    'first_name' => $user->first_name,
    'company' => config('app.name'),
]);
```

Missing variables fall back to the template defaults. HTML values are escaped. Both HTML and plain-text parts are produced.

You can also build a mailable:

```php
Mail::to($user)->send(MailBuilder::mailable('auth.welcome', [
    'first_name' => $user->first_name,
]));
```

## MCP

See [docs/mcp.md](docs/mcp.md). Local server handle defaults to `mail-builder`:

```bash
php artisan mcp:start mail-builder
```

## HubSpot parity

See [docs/hubspot-parity.md](docs/hubspot-parity.md) for what v0 covers vs deferred / out of scope.

## Testing

```bash
composer test
```

## License

MIT
