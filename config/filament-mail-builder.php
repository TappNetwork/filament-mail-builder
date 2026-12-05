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
    | Theme defaults (email-safe)
    |--------------------------------------------------------------------------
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
        'font_family' => "Arial, Helvetica, sans-serif",
        'font_size' => 16,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sample data used for previews when none is supplied
    |--------------------------------------------------------------------------
    */
    'preview_sample_data' => [
        'first_name' => 'Alex',
        'last_name' => 'Rivera',
        'email' => 'alex@example.com',
        'company' => 'Acme Health',
        'unsubscribe_url' => 'https://example.com/unsubscribe',
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | Local STDIO server name registered via Laravel MCP. Consumers can also
    | register a web route themselves if needed.
    |
    */
    'mcp' => [
        'local_name' => 'mail-builder',
        'register_local' => true,
    ],

];
