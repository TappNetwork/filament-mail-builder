<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Workbench\App\Models\User;

Artisan::command('mail-builder:token {role=designer : designer, or publisher to also publish, unpublish, roll back and change the theme} {--plain= : use this secret instead of a random one, for a deployed demo whose token is set in advance} {--sha256= : store this SHA-256 of the secret instead, so a build can seed a token without holding the secret}', function (string $role) {
    $tools = ['get-guide-tool', 'get-template-tool', 'save-template-tool', 'preview-template-tool', 'delete-template-tool', 'get-theme-tool'];
    $abilities = $role === 'publisher'
        ? [...$tools, 'publish-template-tool', 'unpublish-template-tool', 'save-theme-tool', config('filament-mail-builder.mcp.publish_ability')]
        : $tools;

    $token = User::query()->where('email', 'admin@example.com')->firstOrFail()->createToken("workbench-{$role}", $abilities);

    if ($hash = $this->option('sha256')) {
        $token->accessToken->forceFill(['token' => $hash])->save();
        $this->line((string) $token->accessToken->getKey());

        return;
    }

    if ($plain = $this->option('plain')) {
        $token->accessToken->forceFill(['token' => hash('sha256', $plain)])->save();
        $this->line($token->accessToken->getKey().'|'.$plain);

        return;
    }

    $this->line($token->plainTextToken);
})->purpose('Print a Sanctum token for the workbench MCP endpoint at /mcp/mail-builder');

Artisan::command('mail-builder:login-link {email=admin@example.com} {--minutes=30}', function (string $email) {
    $user = User::query()->where('email', $email)->firstOrFail();

    $this->line(URL::temporarySignedRoute('demo.login', now()->addMinutes((int) $this->option('minutes')), ['user' => $user->getKey()]));
})->purpose('Print a temporary signed sign-in URL for the workbench admin panel');
