<?php

use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;

it('fills variables and leaves missing ones blank', function () {
    $result = (new VariableInterpolator)->interpolate(
        'Hello {{ first_name }} from {{company}}{{ missing }}',
        ['first_name' => 'Alex', 'company' => 'Acme'],
        escape: false,
    );

    expect($result)->toBe('Hello Alex from Acme');
});

it('escapes values for html', function () {
    $result = (new VariableInterpolator)->interpolate(
        '<a href="{{ url }}">{{ name }}</a>',
        ['name' => '<script>alert(1)</script>', 'url' => '" onclick="x'],
    );

    expect($result)->toBe('<a href="&quot; onclick=&quot;x">&lt;script&gt;alert(1)&lt;/script&gt;</a>');
});

it('lists the variable names a template uses', function () {
    expect((new VariableInterpolator)->names('{{ a }} {{b}} {{ a }}'))->toBe(['a', 'b']);
});
