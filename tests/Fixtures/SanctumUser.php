<?php

namespace Tapp\FilamentMailBuilder\Tests\Fixtures;

use Laravel\Sanctum\HasApiTokens;

class SanctumUser extends User
{
    use HasApiTokens;

    protected $table = 'users';
}
