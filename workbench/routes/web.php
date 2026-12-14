<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Workbench\App\Models\User;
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

Route::get('/demo/login/{user}', function (Request $request, string $user) {
    Auth::login(User::query()->findOrFail($user));
    $request->session()->regenerate();

    return redirect('/admin/email-templates');
})->middleware(['web', 'signed'])->name('demo.login');
