<?php

use App\Http\Controllers\Api\TelegramBotApiController;
use App\Http\Middleware\AuthenticateTelegramBotService;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/telegram-bot')
    ->middleware([AuthenticateTelegramBotService::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/games', [TelegramBotApiController::class, 'games'])
            ->name('api.telegram-bot.games');
        Route::get('/rates', [TelegramBotApiController::class, 'rates'])
            ->name('api.telegram-bot.rates');
        Route::post('/products', [TelegramBotApiController::class, 'storeProduct'])
            ->name('api.telegram-bot.products.store');
        Route::post('/listings/{requestId}/published', [TelegramBotApiController::class, 'markListingPublished'])
            ->whereUuid('requestId')
            ->name('api.telegram-bot.listings.published');
    });
