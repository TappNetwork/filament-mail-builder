# HubSpot parity for v0

Scope for replacing HubSpot **email template customization** (not workflows/sending logic). Sources: HubSpot marketing email editor docs, personalization tokens, brand kit styling, and HubSpot MCP marketing-email content model (sections → columns → modules).

Prior art considered: Notebrains Filament Email Templates (Unlayer DnD + key-based mailables), Maizzle (Tailwind → email-safe HTML), Mailviews (modular Maizzle components). **This package prefers a structured block/section model that renders to table-based, inline-CSS HTML** over free-form HTML or a third-party DnD editor, so humans and agents produce client-safe mail.

## Built in v0

| HubSpot capability | How we cover it |
| --- | --- |
| Template identity (name / reusable template) | `EmailTemplate` with unique `key` and display `name` |
| Subject line | `subject` field; supports `{{ variables }}` |
| Preview text (inbox snippet) | `preview_text` field; injected as hidden preheader in HTML |
| Drag-and-drop modules / sections | Structured **blocks** (heading, text, button, image, divider, spacer, columns, footer) edited via Filament Builder / MCP JSON — not pixel DnD |
| Personalization tokens + fallbacks | Declared `variables` with defaults; `{{ name }}` filled at render; missing data uses default; HTML-escaped |
| HTML + plain-text parts | Renderer produces both from the same blocks |
| Preview with sample data | Filament preview action + MCP `preview_template` / `preview_theme` + sample data |
| Test send | Filament “Send test” action using Laravel mailer |
| Duplicate / clone | Filament duplicate action + MCP create from existing payload |
| Unsubscribe / footer | Built-in `footer` block **or** theme `footer_html` (theme footer skipped when a footer block exists); optional `unsubscribe_url` variable |
| Brand kit / theme settings | Database-stored brand theme (colors, fonts, logo, widths, footer) with config fallbacks; MCP get/update/validate/preview + Filament Brand theme page |
| Agent-authored templates | MCP tools (list/read/create/update/validate/preview) + theme tools + schema resource for the block model |

## Deferred (later package or later PR)

| HubSpot capability | Why deferred |
| --- | --- |
| Full visual drag-and-drop canvas | v0 uses structured blocks; a richer DnD UI can sit on the same JSON later |
| Multi-column responsive stack rules / breakpoint styles | Columns block is simple (equal or weighted); HubSpot-style mobile overrides later |
| CRM contact “preview as contact” | Sample data JSON for now; contact-record preview belongs with CRM integration |
| Marketing subscription types / CAN-SPAM compliance automation | Footer + unsubscribe URL hook only; compliance workflows are out of this package |
| Saved reusable sections library | Blocks are per-template; shared section library later |
| A/B subject or content variants | Explicitly marketing-tooling; not needed for transactional/registry mail |
| Smart content / audience variants | Belongs with future workflows package |
| Coded HubL/HTML templates | We intentionally avoid free-form HTML as the primary model |
| Image file manager / CDN hosting | Image / logo blocks take URLs; asset hosting is app concern |
| Social follow modules, video thumbnails | Can add as block types later |
| Batch vs automated email types, lists, scheduling | Future **workflows / sending** package — do not block it; this package only stores/renders templates |

## Out of scope

| HubSpot capability | Notes |
| --- | --- |
| Workflows, enrollment, delays, branching | Separate future package |
| Contact lists, segments, suppression | CRM / marketing platform concern |
| Analytics (opens, clicks, bounce) | Observability later; not template builder |
| Landing pages, forms, CTAs as HubSpot objects | Not email templates |
| SMS personalization | Different channel |
| HubSpot Design Manager / HubL | Different stack |
| Replacing HubSpot CRM | Explicitly not the goal |

## Design choices that keep the door open

- Templates are keyed strings (`auth.welcome`) so a future workflow package can reference them without knowing Filament.
- Sending is a thin Mailable/API (`MailBuilder::send($key, $to, $data)`); orchestration stays outside.
- Block JSON is the source of truth for UI, MCP, and renderer — any future DnD editor writes the same schema.
- Brand theme is DB-backed so agents and humans edit one shared kit; config remains deploy-time defaults.
- Unsubscribe URL is a variable (`unsubscribe_url`) consumers or a future compliance layer can supply.
