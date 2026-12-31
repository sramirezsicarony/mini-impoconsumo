<?php

use App\Http\Controllers\DeclaracionController;
use Illuminate\Support\Facades\Route;

// Todas empiezan por /api/v1 (se define en bootstrap/app.php).
Route::get('/declaraciones', [DeclaracionController::class, 'index']);
Route::post('/declaraciones', [DeclaracionController::class, 'store']);
Route::get('/declaraciones/{numero}', [DeclaracionController::class, 'show']);
