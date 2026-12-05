<?php

use Tapp\FilamentMailBuilder\Support\TemplateValidator;

it('rejects unknown block types and accepts a valid payload', function () {
    $validator = new TemplateValidator;

    $invalid = $validator->validate([
        'key' => 'Bad Key',
        'name' => 'X',
        'subject' => 'Hi',
        'blocks' => [
            ['type' => 'marquee', 'data' => []],
        ],
        'variables' => [],
    ]);

    expect($invalid['valid'])->toBeFalse()
        ->and($invalid['errors'])->not->toBeEmpty();

    $valid = $validator->validate([
        'key' => 'auth.welcome',
        'name' => 'Welcome',
        'subject' => 'Hi {{ first_name }}',
        'variables' => [
            ['name' => 'first_name', 'default' => 'friend'],
        ],
        'blocks' => [
            [
                'type' => 'heading',
                'data' => ['text' => 'Hello {{ first_name }}', 'level' => 1],
            ],
        ],
    ]);

    expect($valid['valid'])->toBeTrue()
        ->and($valid['errors'])->toBe([]);
});
