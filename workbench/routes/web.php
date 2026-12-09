<?php

use Illuminate\Support\Facades\Route;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/preview/email/{key}', function (string $key) {
    return response(MailBuilder::render($key, [
        'first_name' => 'Alex',
        'company' => 'Acme Health',
        'action_url' => 'https://example.com/app',
    ])->html)->header('Content-Type', 'text/html; charset=UTF-8');
})->name('preview.email');
