<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\ExigirToken;
use Illuminate\Support\Facades\Route;

// Todas empiezan por /api/v1 (se define en bootstrap/app.php).
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware(ExigirToken::class)->group(function () {
    Route::get('/auth/yo', [AuthController::class, 'yo']);
    Route::post('/usuarios', [UsuarioController::class, 'store']);
});
