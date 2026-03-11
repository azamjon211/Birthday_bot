<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\WebAppController;

Route::post('/webhook', [TelegramController::class, 'webhook']);
Route::get('/app/{telegramId', [ WebAppController::class, 'index']);
Route::post('/app/save', [WebAppController::class, 'save']);
