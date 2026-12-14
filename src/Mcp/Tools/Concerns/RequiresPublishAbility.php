<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools\Concerns;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

/**
 * Tools that change what recipients get need a Sanctum token carrying the dedicated publish ability.
 */
trait RequiresPublishAbility
{
    protected function publishAbilityError(Request $request, string $action): ?Response
    {
        $ability = (string) config('filament-mail-builder.mcp.publish_ability', 'mail-builder:publish');
        $user = $request->user();
        $token = $user !== null && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;

        if ($token === null) {
            return Response::error("{$action} needs a Sanctum token that carries the {$ability} ability.");
        }

        // Not tokenCan(): a wildcard token must not change what recipients get by accident.
        if (! in_array($ability, (array) ($token->abilities ?? []), true)) {
            return Response::error("This token cannot {$action}. It needs the {$ability} ability.");
        }

        return null;
    }
}
