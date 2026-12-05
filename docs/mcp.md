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

## Tools

| Tool | Purpose |
| --- | --- |
| `list-templates` | List keys / names / subjects; optional `search` |
| `read-template` | Full template JSON by `key` |
| `create-template` | Create from `key`, `name`, `subject`, `variables_json`, `blocks_json` |
| `update-template` | Patch an existing template by `key` |
| `validate-template` | Validate a draft payload or an existing key without saving |
| `preview-template` | Render subject + HTML + plain text with `sample_data_json` |

JSON fields (`variables_json`, `blocks_json`, `sample_data_json`) are strings containing JSON so tool schemas stay simple across clients.

## Agent workflow that works with Laravel

1. Read the block-model resource.
2. Draft blocks for the message (heading → text → button → footer is a good default).
3. Declare every `{{ variable }}` with a default.
4. Call `validate-template`. Fix errors before saving.
5. Call `create-template` or `update-template`.
6. Call `preview-template` with realistic sample data.
7. The host app sends mail with:

```php
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

MailBuilder::send('auth.welcome', $user->email, [
    'first_name' => $user->first_name,
]);
```

Laravel fills missing variables from template defaults, escapes HTML values, and attaches both HTML and plain-text parts.

## Design tips for agents

- Prefer structured blocks over raw HTML. The renderer owns email-client quirks.
- Keep text HTML simple (`p`, `strong`, `em`, `a`, `br`, lists).
- Use absolute `https://` URLs for images and buttons.
- Put compliance copy in a `footer` block and pass `unsubscribe_url` when sending marketing mail.
- Do not invent workflow, list, or scheduling fields here — those belong in a future sending package that only needs the template `key`.
