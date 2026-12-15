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
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | Admin pages show saved times in this timezone, for example
    | 'America/New_York'. Null uses the app timezone.
    |
    */
    'display_timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Templates the app sends
    |--------------------------------------------------------------------------
    |
    | List one class per email, each implementing
    | Tapp\FilamentMailBuilder\Templates\MailTemplate. The class declares the
    | key, the variables agents may use with their preview samples, and builds
    | the real values at send time:
    |
    | 'templates' => [
    |     App\Mail\Templates\OrderShipped::class,
    | ],
    |
    | Send with MailBuilder::send(new OrderShipped($order), $order->customer).
    |
    */
    'templates' => [],

    /*
    |--------------------------------------------------------------------------
    | Theme defaults (email-safe)
    |--------------------------------------------------------------------------
    |
    | Fallbacks when no brand theme has been saved on the Brand theme page.
    | get-guide-tool hands these to agents. Templates refer to them with theme
    | tags such as {{ theme.button_background }} and {{ theme.footer }}, filled
    | from the current theme on every send and preview. A non-empty footer_html
    | must reach every email through {{ theme.footer }}.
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
        // publish-template and unpublish-template need a Sanctum token that carries exactly this ability.
        // A wildcard token or one that only has the tool-name ability cannot change what recipients get.
        'publish_ability' => 'mail-builder:publish',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Name a gate here to limit who can open the Brand theme page, for example
    | Gate::define('manageMailBuilderTheme', fn (User $user) => $user->isAdmin()).
    | Null leaves it open to every user who can reach the panel.
    |
    */
    'authorization' => [
        'theme' => null,
        // Gate for editing template text in the admin (saves a draft). Null lets every panel user edit.
        'edit' => null,
        // Gate for publishing a draft from the admin. Null hides the publish button; agents still publish over MCP.
        'publish' => null,
    ],

];
