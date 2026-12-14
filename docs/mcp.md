# MCP tools

Agents design, publish and retire emails, and change the brand theme, through nine Laravel MCP tools. The Filament admin only displays the result. The package registers a local STDIO server named `mail-builder`. For remote agents, register a web route in the app behind token auth:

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

## Create, read, update, delete

A template key comes from a registered class, so there is no tool that creates a key.

| Operation | Tool |
| --- | --- |
| Create | `save-template-tool` for a registered key with no versions yet saves its first version. |
| Read | `get-guide-tool` lists every key with its published and latest version. `get-template-tool` returns one version and the history. |
| Update | `save-template-tool` saves a new version. Versions are immutable. `publish-template-tool` makes one live. |
| Delete | `delete-template-tool` with `version` deletes one saved version. Without `version` it deletes every saved version of the key. |
| Stop sending | `unpublish-template-tool` leaves no version live and keeps every version. |

The live version cannot be deleted. Unpublish first. A template with no versions left disappears from the admin until an agent saves a new version. Deleting the newest version frees its number for the next save.

## Tools

| Tool | Inputs | Returns |
| --- | --- | --- |
| `get-guide-tool` | `key` (optional) | Markdown rules and skeleton, plus `theme`, `required_footer_html`, and `templates` (key, name, description, variables with sample values, published and latest version with hash) |
| `get-template-tool` | `key`, `version` (optional, newest by default) | `version`, `status`, `content_hash`, `subject`, `html`, `note`, `history` |
| `save-template-tool` | `key`, `subject`, `html`, `note` (optional) | `version`, `content_hash`, `status` (`draft` unless identical to the published version), `created`, `warnings`. Lint errors return a tool error and save nothing |
| `preview-template-tool` | `key`, and `version` or unsaved `subject` plus `html`; `sample_data_json`, `variables` (`highlighted`, the default, or `raw`) and `width` (320 to 1200, default 600) optional | A PNG image part, plus `content_hash`, `variables`, rendered `subject`, the `source_html` you would save (never the highlighted render) and `text`, `preview_url` (signed, 30 minutes, omitted when `sample_data_json` is set), `lint` errors and warnings, and `image` (`attached` or why not) |
| `publish-template-tool` | `key`, `version`, `content_hash` | `version`, `content_hash`, `status: published`, `published_at`. A hash mismatch returns a tool error |
| `unpublish-template-tool` | `key` | `status: unpublished` and `previously_published_version` (null when none was live) |
| `get-theme-tool` | none | `theme` (every field, current value), `saved_fields` (the rest come from config), and `fields` (type, description, required, hex, min and max per field) |
| `save-theme-tool` | any theme fields (only the ones to change) | `theme`, `changed_fields`, `warnings`. Same rules as the Brand theme page. Invalid or unknown fields return a tool error and save nothing. Needs `mail-builder:publish` |
| `delete-template-tool` | `key`, `version` (optional) | `deleted` (`version` or `template`), `version` when one version went, and `remaining_versions`. Refuses the live version. Needs `mail-builder:publish` for a version that was ever published or a whole template |

## Brand theme

The theme is design guidance plus the required footer. It is not rendered into saved versions, so `save-theme-tool` never changes a live email. A new `footer_html` makes every later save include its text, so after changing the footer, save new versions that contain it and publish them. The Brand theme page in the admin edits the same theme with the same rules.

## Abilities

Each tool is its own token ability, named after the tool. Give a design agent a token without `publish-template-tool`, and nothing it does can change a sent email.

Publishing has a second, dedicated ability. `publish-template-tool`, `unpublish-template-tool`, `save-theme-tool`, and `delete-template-tool` when it deletes a version that was ever published or a whole template also require the request to use a Sanctum token that lists `mail-builder:publish` (`filament-mail-builder.mcp.publish_ability`). The tool refuses requests with no token, a wildcard (`*`) token, and a token that only has the tool-name ability, so gating by tool name or `*` is not enough. A publisher token needs both `publish-template-tool` (to call the tool) and `mail-builder:publish`.

The Filament admin has no write actions, so there is no gate to configure.
