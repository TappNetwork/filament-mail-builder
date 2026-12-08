<?php

use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;
use Tapp\FilamentMailBuilder\Preview\PreviewController;
use Tapp\FilamentMailBuilder\Preview\PreviewLinks;

Route::get(trim((string) config('filament-mail-builder.preview.route_prefix', 'mail-builder/previews'), '/').'/{preview}', PreviewController::class)
    ->middleware(ValidateSignature::class)
    ->whereUuid('preview')
    ->name(PreviewLinks::ROUTE);
