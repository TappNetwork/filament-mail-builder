<?php

use Illuminate\Support\Facades\Artisan;
use Workbench\App\Models\User;

Artisan::command('mail-builder:token {role=designer : designer, or publisher to also publish, unpublish and roll back}', function (string $role) {
    $tools = ['get-guide-tool', 'get-template-tool', 'save-template-tool', 'preview-template-tool', 'delete-template-tool'];
    $abilities = $role === 'publisher'
        ? [...$tools, 'publish-template-tool', 'unpublish-template-tool', config('filament-mail-builder.mcp.publish_ability')]
        : $tools;

    $this->line(User::query()->where('email', 'admin@example.com')->firstOrFail()->createToken("workbench-{$role}", $abilities)->plainTextToken);
})->purpose('Print a Sanctum token for the workbench MCP endpoint at /mcp/mail-builder');
