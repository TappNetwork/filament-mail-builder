<?php

namespace Tapp\FilamentMailBuilder\Tests\Fixtures;

/**
 * Stands in for a Sanctum user signed in with a personal access token.
 */
class TokenUser extends User
{
    /**
     * @var list<string>
     */
    public array $abilities = [];

    public function currentAccessToken(): object
    {
        return (object) ['abilities' => $this->abilities];
    }

    public function tokenCan(string $ability): bool
    {
        return in_array('*', $this->abilities, true) || in_array($ability, $this->abilities, true);
    }
}
