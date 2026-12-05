<?php

use Illuminate\Support\Facades\Route;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/preview/email/{key}', function (string $key) {
    $rendered = MailBuilder::render($key, [
        'first_name' => 'Alex',
        'company' => 'DE Health Force',
        'unsubscribe_url' => 'https://example.com/unsubscribe',
    ]);

    return response($rendered['html'])->header('Content-Type', 'text/html; charset=UTF-8');
})->name('preview.email');
