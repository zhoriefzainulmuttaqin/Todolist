<?php

use App\Http\Controllers\DirectiveController;
use App\Http\Middleware\McpToken;
use Illuminate\Support\Facades\Route;

Route::post('ai/directives', [DirectiveController::class, 'storeFromApi'])
    ->middleware([McpToken::class, 'throttle:30,1'])
    ->name('api.directives.store');
