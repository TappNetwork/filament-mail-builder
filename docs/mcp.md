# MCP tools for Filament Mail Builder

Agents design email templates through Laravel MCP. The package registers a local STDIO server named `mail-builder` (configurable). Start it from a Laravel app with:

```bash
php artisan mcp:start mail-builder
```

Or register a web server in the host app if you prefer HTTP:

```php
use Laravel\Mcp\Facades\Mcp;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;

Mcp::web('/mcp/mail-builder', MailBuilderServer::class);
```

## Resource: block model

Read `mail-builder://schema/block-model` first. It documents:

- Template fields (`key`, `name`, `subject`, `preview_text`, `variables`, `blocks`)
- Variable syntax (`{{ name }}`) and defaults
- Allowed block types and fields
- Email-safe rules (tables/inline CSS are produced by the renderer; agents should not invent full HTML documents)
- **Brand theme** keys (colors, fonts, logo, footer) stored in the database with config fallbacks

## Tools

| Tool | Purpose |
| --- | --- |
| `list-templates` | List keys / names / subjects; optional `search` |
| `read-template` | Full template JSON by `key` |
| `create-template` | Create from `key`, `name`, `subject`, `variables_json`, `blocks_json` |
| `update-template` | Patch an existing template by `key` |
| `validate-template` | Validate a draft payload or an existing key without saving |
| `preview-template` | Render subject + HTML + plain text with `sample_data_json` (uses current brand theme) |
| `get-theme` | Resolved brand theme + stored overrides + config defaults |
| `update-theme` | Merge (or `replace`) theme keys from `theme_json` into the database |
| `validate-theme` | Validate a theme payload without saving |
| `preview-theme` | Render a template with the current theme, or a draft `theme_json` |

JSON fields (`variables_json`, `blocks_json`, `sample_data_json`, `theme_json`) are strings containing JSON so tool schemas stay simple across clients.

## Brand theme

Theme values are **not config-only**. Config under `filament-mail-builder.theme` supplies defaults; MCP / the Filament “Brand theme” page persist overrides in `mail_builder_themes`.

Typical keys: `content_width`, `background_color`, `body_color`, `text_color`, `muted_color`, `link_color`, `button_background`, `button_text`, `font_family`, `font_size`, `logo_url`, `logo_alt`, `logo_width`, `footer_html`.

The renderer prepends `logo_url` (when set). Relative `logo_url` values (for example `/images/logo.png`) are resolved against `APP_URL` at render time — email clients cannot load app-local or relative paths, so prefer an absolute `https://` URL in production.

**Footer once:** brand `footer_html` is appended **only when the template has no `footer` block**. If a template includes a `footer` block, that block is the sole footer and theme `footer_html` is skipped. Prefer theme footer for shared brand/compliance copy across templates, or a per-template footer block — not both, or agents will see unexpected missing theme footers.

## Agent workflow that works with Laravel

1. Read the block-model resource (includes theme docs).
2. Optionally `get-theme` / `update-theme` so colors and logo match the brand.
3. Draft blocks for the message (heading → text → button → footer is a good default).
4. Declare every `{{ variable }}` with a default.
5. Call `validate-template`. Fix errors before saving.
6. Call `create-template` or `update-template`.
7. Call `preview-theme` (or `preview-template`) with realistic sample data.
8. The host app sends mail with:

```php
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

MailBuilder::send('auth.welcome', $user->email, [
    'first_name' => $user->first_name,
]);
```

Laravel fills missing variables from template defaults, escapes HTML values, applies the stored brand theme, and attaches both HTML and plain-text parts.

## Design tips for agents

- Prefer structured blocks over raw HTML. The renderer owns email-client quirks.
- Keep text HTML simple (`p`, `strong`, `em`, `a`, `br`, lists).
- Use absolute `https://` URLs for images, buttons, and `logo_url` (relative logo paths work via `APP_URL`, but absolute is safer for real inboxes).
- Put compliance copy in **either** a template `footer` block **or** theme `footer_html` (not both — theme footer is skipped when a footer block exists). Pass `unsubscribe_url` when sending marketing mail.
- Do not invent workflow, list, or scheduling fields here — those belong in a future sending package that only needs the template `key`.
