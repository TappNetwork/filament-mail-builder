<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    */
    'navigation_group' => 'Mail',
    'navigation_icon' => 'heroicon-o-envelope',
    'navigation_sort' => 50,

    /*
    |--------------------------------------------------------------------------
    | Templates the app sends
    |--------------------------------------------------------------------------
    |
    | Agents can only design keys listed here, and only use the variables
    | each key lists. The app fills those variables at send time; the sample
    | values fill previews.
    |
    | 'orders.shipped' => [
    |     'name' => 'Order shipped',
    |     'description' => 'Sent when an order leaves the warehouse.',
    |     'variables' => [
    |         'first_name' => ['description' => 'Recipient first name', 'sample' => 'Alex'],
    |         'tracking_url' => ['description' => 'Carrier tracking link', 'sample' => 'https://example.com/track/123'],
    |     ],
    | ],
    |
    */
    'templates' => [],

    /*
    |--------------------------------------------------------------------------
    | Theme defaults (email-safe)
    |--------------------------------------------------------------------------
    |
    | Fallbacks when no brand theme has been saved on the Brand theme page.
    | get-guide-tool hands these to agents. A non-empty footer_html is the
    | required footer: the linter rejects HTML that does not contain its text.
    |
    */
    'theme' => [
        'content_width' => 600,
        'background_color' => '#f4f4f5',
        'body_color' => '#ffffff',
        'text_color' => '#18181b',
        'muted_color' => '#71717a',
        'link_color' => '#1d4ed8',
        'button_background' => '#18181b',
        'button_text' => '#ffffff',
        'font_family' => 'Arial, Helvetica, sans-serif',
        'font_size' => 16,
        'logo_url' => '',
        'logo_alt' => '',
        'logo_width' => 160,
        'footer_html' => '',
    ],

    /*
    |--------------------------------------------------------------------------
    | Lint
    |--------------------------------------------------------------------------
    */
    'lint' => [
        'max_bytes' => 100_000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Previews
    |--------------------------------------------------------------------------
    |
    | PNG previews follow the Filament LMS certificate PDF drivers. An explicit
    | FILAMENT_MAIL_BUILDER_PREVIEW_DRIVER (cloudflare, browsershot or none)
    | always wins. When it is unset: cloudflare if CLOUDFLARE_ACCOUNT_ID and
    | CLOUDFLARE_BROWSER_RENDERING_API_TOKEN (or CLOUDFLARE_API_TOKEN) are set,
    | else browsershot if spatie/browsershot is installed, else no image. The
    | preview still returns the HTML, content_hash and a signed preview_url.
    |
    | Credentials may also live in config/services.php as
    | services.cloudflare.api_token and services.cloudflare.account_id.
    |
    */
    'preview' => [
        'driver' => env('FILAMENT_MAIL_BUILDER_PREVIEW_DRIVER'),
        'width' => 600,
        'url_ttl_minutes' => 30,
        'route_prefix' => 'mail-builder/previews',
        'cloudflare' => [
            'api_token' => env('CLOUDFLARE_BROWSER_RENDERING_API_TOKEN', env('CLOUDFLARE_API_TOKEN')),
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
            'timeout' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | Local STDIO server name registered via Laravel MCP. Register a web
    | route in the app with Mcp::web() for remote agents.
    |
    */
    'mcp' => [
        'local_name' => 'mail-builder',
        'register_local' => true,
        // publish-template needs a Sanctum token that carries exactly this ability. A wildcard token or
        // one that only has the tool-name ability cannot publish.
        'publish_ability' => 'mail-builder:publish',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | The Filament publish and roll back actions check this gate for the signed
    | in user, with the EmailTemplate as the argument. Define it in the app,
    | for example Gate::define('publishEmailTemplate', fn (User $user) => ...).
    | Without a gate by that name, nobody can publish from the admin.
    |
    */
    'authorization' => [
        'publish' => 'publishEmailTemplate',
    ],

];
