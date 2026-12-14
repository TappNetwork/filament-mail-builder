# Filament Mail Builder

A Laravel and Filament package for transactional email templates that agents design over MCP. An agent writes a full HTML email with the user, previews it as a PNG, and saves it as a draft. A version reaches recipients only when someone publishes it with the content hash of the preview they approved.

## Requirements

- PHP ^8.3
- Laravel ^12 or ^13
- Filament ^5
- `laravel/mcp` ^1
- For PNG previews: Cloudflare Browser Run credentials, or `spatie/browsershot` with Node and Chrome

## Installation

```bash
composer require tapp/filament-mail-builder
php artisan vendor:publish --tag="filament-mail-builder-migrations"
php artisan vendor:publish --tag="filament-mail-builder-config"
php artisan migrate
```

Register the plugin on a Filament panel:

```php
use Tapp\FilamentMailBuilder\FilamentMailBuilderPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugin(FilamentMailBuilderPlugin::make());
}
```

## Register the emails your app sends

Write one class per email. It implements `Tapp\FilamentMailBuilder\Templates\MailTemplate` and is the only place its key, its variables, their preview samples and their real values live, so the design and the send-time data cannot drift apart.

```php
use Tapp\FilamentMailBuilder\Templates\MailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateVariable;

final readonly class WelcomeEmail implements MailTemplate
{
    public function __construct(private User $user) {}

    public static function key(): string { return 'auth.welcome'; }
    public static function name(): string { return 'Welcome email'; }
    public static function description(): string { return 'Sent when an account is created.'; }

    public static function variables(): array
    {
        return [
            'first_name' => new TemplateVariable('Recipient first name', 'Alex'),
            'action_url' => new TemplateVariable('Link to the account', 'https://example.com/app'),
        ];
    }

    public function data(): array
    {
        return [
            'first_name' => $this->user->first_name,
            'action_url' => route('account'),
        ];
    }
}
```

List the classes in `config/filament-mail-builder.php`. Agents can only design these keys and only use the variables each class declares.

```php
'templates' => [
    App\Mail\Templates\WelcomeEmail::class,
],
```

## Send mail

```php
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

if (MailBuilder::isPublished(WelcomeEmail::key())) {
    MailBuilder::send(new WelcomeEmail($user), $user->email);
}
```

Sending reads only the published version. `data()` must return exactly the declared variables, or the send throws. Values are HTML-escaped, and a plain-text part is generated from the HTML. `MailBuilder::mailable($template)` returns the mailable instead.

## Versions and publishing

- Every save creates an immutable draft version with a `content_hash` (sha256 of the subject and HTML). Saving identical content returns the existing version.
- Publishing takes a version number and the hash the user approved, and fails if they differ.
- Publishing an older version rolls back.
- Versions are immutable. Deleting the newest version frees its number for the next save.
- The Filament resource is display only. It lists templates, previews what is live and the latest draft when it differs, and previews any version in the history. It has no editor and no publish button.
- Agents do every write over MCP. A template key comes from a registered class, so create is the first `save-template-tool` call for that key, update is a new saved version, and delete removes saved versions with `delete-template-tool`. `unpublish-template-tool` stops sending an email without deleting anything. The live version cannot be deleted.
- `publish-template-tool`, `unpublish-template-tool`, and `delete-template-tool` for a version that was ever published or for a whole template need a Sanctum token with the `mail-builder:publish` ability. A designer token can still delete drafts that were never published (`filament-mail-builder.mcp.publish_ability`). A wildcard token, a session user, or a token with only the tool-name ability is refused.

## Brand theme

The theme holds brand colors, fonts, the logo and the required footer. Agents get it from `get-guide-tool` and design with it. It is not rendered into saved versions, so changing it never changes a live email. A non-empty `footer_html` is the required footer: every later save must contain its text.

- Agents read it with `get-theme-tool` and change it with `save-theme-tool`, sending only the fields to change. `save-theme-tool` needs the `mail-builder:publish` ability, because the theme is brand-wide and the footer gates every later save.
- The Brand theme page in the admin still edits it. The form and the tool share the rules in `ThemeSchema` and save through `ThemeRepository::replace()`, so they reject the same values.
- The page is open to every panel user. To limit it, name a gate in `filament-mail-builder.authorization.theme`:

```php
Gate::define('manageMailBuilderTheme', fn (User $user): bool => $user->isAdmin());
```

## Lint

Saves are rejected for markup that email clients drop or that is unsafe: scripts, iframes, forms, embeds, `<link>`, event handler attributes, URLs whose scheme is not https, http, mailto or tel (tabs, newlines and entities inside the scheme are stripped before the check), `http://` images, variables in unquoted attributes, `style` attributes or `<style>` blocks, `@import`, documents over 100 KB, variables the key does not list, and a missing required footer. The required footer is the `footer_html` on the Brand theme page. Layout problems such as missing table layout or image `alt` text come back as warnings.

## PNG previews

The driver choice copies the Filament LMS certificate PDFs:

1. `FILAMENT_MAIL_BUILDER_PREVIEW_DRIVER` (`cloudflare`, `browsershot` or `none`) always wins.
2. Otherwise `cloudflare` when `CLOUDFLARE_ACCOUNT_ID` and `CLOUDFLARE_BROWSER_RENDERING_API_TOKEN` (or `CLOUDFLARE_API_TOKEN`) are set. The token needs the `Browser Run - Edit` permission (the older docs call it Browser Rendering). The driver posts to `/accounts/{id}/browser-run/screenshot`.
3. Otherwise `browsershot` when `spatie/browsershot` is installed.
4. Otherwise no image. Previews still return the HTML, the hash and a signed preview URL.

Previews use the key's sample values, highlighted in the body text so reviewers can see what the app fills in. Pass `variables: raw` (MCP) or pick "Variable tags" (admin preview) to see the `{{ variable }}` tags instead. Sent mail never carries the highlight. `sample_data_json` overrides are rendered into the PNG, so they reach the screenshot driver (Cloudflare when configured). Use made-up values, not real recipient data. A preview with overrides gets no signed `preview_url`, so overrides are never cached.

## MCP

See [docs/mcp.md](docs/mcp.md). The local server handle defaults to `mail-builder`:

```bash
php artisan mcp:start mail-builder
```

## Upgrading from 0.2

- The admin no longer publishes or rolls back. Publishing, rolling back and unpublishing go through MCP with a publisher Sanctum token that carries `mail-builder:publish`.
- Remove the `publishEmailTemplate` gate from your app and `authorization.publish` from a published `config/filament-mail-builder.php`. Nothing reads them anymore. The new optional `authorization.theme` gate limits the Brand theme page.
- Theme validation is stricter. Every color, including `button_background` and `button_text`, must be a hex color, and `content_width`, `font_size` and `logo_width` have the same maximums as the admin form (800, 32 and 600).
- If you published the package views, delete `resources/views/vendor/filament-mail-builder/filament/version.blade.php`. The template page now uses `current.blade.php` and `history.blade.php`, so the old override is unused.

## Try it locally

The workbench app seeds one live version and one newer draft of the welcome email.

```bash
composer build
vendor/bin/testbench migrate:fresh --seed
vendor/bin/testbench serve
vendor/bin/testbench mail-builder:token publisher
```

Sign in at `/admin` with `admin@example.com` and `password` to see the display-only admin. The last command prints a Sanctum token for the MCP endpoint at `/mcp/mail-builder`. Pass `designer` instead of `publisher` for a token that cannot publish or unpublish.

## Testing

```bash
composer test
```

## License

MIT
