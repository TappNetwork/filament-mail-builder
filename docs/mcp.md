# MCP tools

Agents design emails through five Laravel MCP tools. The package registers a local STDIO server named `mail-builder`. For remote agents, register a web route in the app behind token auth:

```php
use Laravel\Mcp\Facades\Mcp;
use Tapp\FilamentMailBuilder\Mcp\MailBuilderServer;

Mcp::web('/mcp/mail-builder', MailBuilderServer::class)
    ->middleware(['auth:sanctum', 'throttle:mcp']);
```

## Workflow

1. `get-guide-tool` returns the rules, a starter skeleton, the theme, the required footer and the template keys.
2. The agent drafts HTML and calls `preview-template-tool` with unsaved `subject` and `html`, and shows the user the PNG.
3. `save-template-tool` stores a draft version and returns its `version` and `content_hash`.
4. `preview-template-tool` with `version` renders what was saved. The user approves that PNG.
5. `publish-template-tool` with that `version` and `content_hash` makes it live.

## Tools

| Tool | Inputs | Returns |
| --- | --- | --- |
| `get-guide-tool` | `key` (optional) | Markdown rules and skeleton, plus `theme`, `required_footer_html`, and `templates` (key, name, description, variables with sample values, published and latest version with hash) |
| `get-template-tool` | `key`, `version` (optional, newest by default) | `version`, `status`, `content_hash`, `subject`, `html`, `note`, `history` |
| `save-template-tool` | `key`, `subject`, `html`, `note` (optional) | `version`, `content_hash`, `status` (`draft` unless identical to the published version), `created`, `warnings`. Lint errors return a tool error and save nothing |
| `preview-template-tool` | `key`, and `version` or unsaved `subject` plus `html`; `sample_data_json`, `variables` (`highlighted`, the default, or `raw`) and `width` (320 to 1200, default 600) optional | A PNG image part, plus `content_hash`, `variables`, rendered `subject`, the `source_html` you would save (never the highlighted render) and `text`, `preview_url` (signed, 30 minutes, omitted when `sample_data_json` is set), `lint` errors and warnings, and `image` (`attached` or why not) |
| `publish-template-tool` | `key`, `version`, `content_hash` | `version`, `content_hash`, `status: published`, `published_at`. A hash mismatch returns a tool error |

## Abilities

Each tool is its own token ability, named after the tool. Give a design agent a token without `publish-template-tool`, and nothing it does can change a sent email.

Publishing has a second, dedicated ability. `publish-template-tool` also requires the request to use a Sanctum token that lists `mail-builder:publish` (`filament-mail-builder.mcp.publish_ability`). The tool refuses requests with no token, a wildcard (`*`) token, and a token that only has the tool-name ability, so gating by tool name or `*` is not enough. A publisher token needs both `publish-template-tool` (to call the tool) and `mail-builder:publish`.

The Filament publish and roll back actions use the `publishEmailTemplate` gate instead. See the README.
