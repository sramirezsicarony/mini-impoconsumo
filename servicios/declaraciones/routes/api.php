<?php

use App\Http\Controllers\DeclaracionController;
use App\Http\Middleware\ExigirToken;
use Illuminate\Support\Facades\Route;

// Todas empiezan por /api/v1 (se define en bootstrap/app.php) y todas exigen token.
Route::middleware(ExigirToken::class)->group(function () {
    Route::get('/declaraciones', [DeclaracionController::class, 'index']);
    Route::post('/declaraciones', [DeclaracionController::class, 'store']);
    Route::get('/declaraciones/{numero}', [DeclaracionController::class, 'show']);
    Route::post('/declaraciones/{numero}/presentar', [DeclaracionController::class, 'presentar']);
});
