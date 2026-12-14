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
- The Filament resource lists templates, previews what is live and the latest draft when it differs, and previews any version in the history.
- **Edit text** lets people reword a template's text and move, add or remove its variables (shown as chips), with bold, italic and links. It saves a new draft through the same save path and lint as MCP, noted "Text edited by <name>". It changes only the bytes between the tags of each edited block, so the agent's layout and attributes stay exactly as saved. Agents mark editable blocks with `data-mb-editable="name"`; a template with no markers treats every text-only block as editable. Gate it with `filament-mail-builder.authorization.edit` (null lets every panel user edit).
- **Publish vN** on the latest draft appears only when `filament-mail-builder.authorization.publish` names a gate the user passes. Agents still publish over MCP.
- Agents do every write over MCP. A template key comes from a registered class, so create is the first `save-template-tool` call for that key, update is a new saved version, and delete removes saved versions with `delete-template-tool`. `unpublish-template-tool` stops sending an email without deleting anything. The live version cannot be deleted.
- `publish-template-tool`, `unpublish-template-tool`, and `delete-template-tool` for a version that was ever published or for a whole template need a Sanctum token with the `mail-builder:publish` ability. A designer token can still delete drafts that were never published (`filament-mail-builder.mcp.publish_ability`). A wildcard token, a session user, or a token with only the tool-name ability is refused.

## Brand theme

The theme holds brand colors, the font, the logo and the footer. **A theme change applies immediately** to every send, to the MCP preview and to every preview in the admin, including emails that are already published, with no new version.

Templates refer to the theme instead of copying it, with reserved tags the renderer fills from the current theme on every render:

| Tag | Fills |
| --- | --- |
| `{{ theme.background_color }}`, `body_color`, `text_color`, `muted_color`, `link_color`, `button_background`, `button_text` | A hex color |
| `{{ theme.font_family }}`, `font_size`, `content_width`, `logo_width` | A CSS-safe font stack or a number |
| `{{ theme.logo }}` | The logo `<img>`, or nothing when no logo is set |
| `{{ theme.footer }}` | The footer HTML, or nothing when it is empty |

- Value tags are HTML-escaped and only exist for fields validated as safe in an attribute or a `style` value: colors are hex, `font_family` allows only letters, digits, spaces and `, . _ - ' "`, and no theme string may contain `{{` or `}}`. The logo URL, logo alt and footer are only reachable through the `logo` and `footer` tags.
- `{{ theme.logo }}` and `{{ theme.footer }}` expand to markup, so the linter only allows them in the body, never inside a tag, `<style>` or `<title>`. The footer is checked when the theme is saved: no scripts, forms, `<style>`, `<meta>`, event handlers or `javascript:` links. Every `href` and `src` is checked again at render.
- Theme tags are filled before app variables, so a variable value of `{{ theme.footer }}` stays literal text.
- Theme tags work in the HTML only, not the subject. A queued `TemplateMailable` renders when it is built, so it carries the theme from the moment it was queued.
- When the theme has a footer, a template must contain `{{ theme.footer }}` or, for older templates, the footer text. A typed footer or typed theme color is a lint warning. Using the tag and typing the footer too is a warning, because recipients would see it twice.

**Publishing and approval.** The content hash covers the template's own subject and HTML source, so it does not change when the theme changes, and a publish with an approved hash still works. What recipients see can change without a publish, so changing the theme is a publisher action: `save-theme-tool` needs `mail-builder:publish`. Previews always render the current theme, so an approval reflects the theme at that moment.

**Templates saved before theme tags.** They keep the colors and footer they were saved with and render exactly as before, with no footer added and no double footer. To bring one under the theme, have the agent save a new version that replaces typed colors with theme tags and the typed footer with `{{ theme.footer }}`, preview it, then publish. `get-template-tool` shows the source and the preview's lint warnings name each typed color and footer to replace.

- Agents read the theme with `get-theme-tool` (and `theme_tags` in `get-guide-tool`) and change it with `save-theme-tool`, sending only the fields to change.
- The Brand theme page in the admin still edits it. The form and the tool share the rules in `ThemeSchema` and save through `ThemeRepository::replace()`, so they reject the same values.
- The page is open to every panel user. To limit it, name a gate in `filament-mail-builder.authorization.theme`:

```php
Gate::define('manageMailBuilderTheme', fn (User $user): bool => $user->isAdmin());
```

## Lint

Saves are rejected for markup that email clients drop or that is unsafe: scripts, iframes, forms, embeds, `<link>`, event handler attributes, URLs whose scheme is not https, http, mailto or tel (tabs, newlines and entities inside the scheme are stripped before the check), `http://` images, variables in unquoted attributes, `style` attributes or `<style>` blocks, `@import`, documents over 100 KB, variables the key does not list, and a missing footer when the theme has one, an unknown `{{ theme.… }}` tag, or a theme block tag inside a tag. A non-empty `footer_html` on the Brand theme page must reach the email through `{{ theme.footer }}` (typed footer text from older templates also passes, with a warning). Layout problems such as missing table layout or image `alt` text come back as warnings.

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

- **Theme changes now apply to live mail.** Existing templates keep their typed colors and footer until you save new versions that use theme tags. See Brand theme. A theme with a footer now warns on typed footers instead of requiring a copy of the text.
- The admin no longer publishes or rolls back. Publishing, rolling back and unpublishing go through MCP with a publisher Sanctum token that carries `mail-builder:publish`.
- Remove the `publishEmailTemplate` gate from your app and `authorization.publish` from a published `config/filament-mail-builder.php`. Nothing reads them anymore. The new optional `authorization.theme` gate limits the Brand theme page.
- Theme validation is stricter. `font_family` allows only letters, digits, spaces and `, . _ - ' "`, no theme string may contain `{{` or `}}`, and `footer_html` may not contain forbidden elements, `<style>`, `<meta>`, handlers or `javascript:` links. Every color, including `button_background` and `button_text`, must be a hex color, and `content_width`, `font_size` and `logo_width` have the same maximums as the admin form (800, 32 and 600).
- If you published the package views, delete `resources/views/vendor/filament-mail-builder/filament/version.blade.php`. The template page now uses `current.blade.php` and `history.blade.php`, so the old override is unused.

## Try it locally

The workbench app seeds a theme footer, one live version that uses theme tags, and one newer draft of the welcome email.

```bash
composer build
vendor/bin/testbench migrate:fresh --seed
vendor/bin/testbench serve
vendor/bin/testbench mail-builder:token publisher
```

Sign in at `/admin` with `admin@example.com` and `password` to see the display-only admin. The last command prints a Sanctum token for the MCP endpoint at `/mcp/mail-builder`. Pass `designer` instead of `publisher` for a token that cannot publish, unpublish or change the theme. To see a theme change reach live mail, change the theme (for example `button_background`) with `save-theme-tool`, then reload the template page.

## Testing

```bash
composer test
```

## License

MIT
