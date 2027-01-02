<?php

use App\Http\Controllers\TornaguiaController;
use App\Http\Middleware\ExigirToken;
use Illuminate\Support\Facades\Route;

// Todas empiezan por /api/v1 (se define en bootstrap/app.php) y todas exigen token.
Route::middleware(ExigirToken::class)->group(function () {
    Route::get('/tornaguias', [TornaguiaController::class, 'index']);
    Route::get('/tornaguias/{numero}', [TornaguiaController::class, 'show']);
});
