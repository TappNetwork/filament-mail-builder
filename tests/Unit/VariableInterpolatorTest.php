<?php

use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;

it('fills variables and falls back to defaults', function () {
    $interpolator = new VariableInterpolator;

    $result = $interpolator->interpolate(
        'Hello {{ first_name }} from {{ company }}',
        ['first_name' => 'Alex'],
        ['first_name' => 'friend', 'company' => 'Acme'],
        escape: false,
    );

    expect($result)->toBe('Hello Alex from Acme');
});

it('escapes html when rendering for html parts', function () {
    $interpolator = new VariableInterpolator;

    $result = $interpolator->interpolate(
        '<p>{{ name }}</p>',
        ['name' => '<script>alert(1)</script>'],
        [],
        escape: true,
    );

    expect($result)->toBe('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>');
});
