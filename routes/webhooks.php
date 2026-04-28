<?php

declare(strict_types=1);

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhooks
|--------------------------------------------------------------------------
| Public endpoints for receiving webhooks from Meta (Facebook/Instagram).
| No authentication required as Meta sends from their servers.
*/

Route::prefix('webhooks')->group(function (): void {
    // Facebook and Instagram webhooks
    Route::get('/meta', [WebhookController::class, 'verify'])->name('webhooks.meta.verify');
    Route::post('/meta', [WebhookController::class, 'handle'])->name('webhooks.meta.handle');
});
