<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Here is where you can register API routes that are general.
|*/

Route::get('/ping', fn () => response()->json(['message' => 'pong']));

// Webhook routes (no authentication required)
require __DIR__.'/webhooks.php';
