<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\JikanController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\QuizController; // [UAP QUIZ] Import QuizController
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (Akses Tanpa Login / Tanpa Token)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

// External API: Jikan (MyAnimeList)
Route::prefix('jikan')->group(function () {
    Route::get('/anime', [JikanController::class, 'anime']);
    Route::get('/manga', [JikanController::class, 'manga']);
    Route::get('/movies', [JikanController::class, 'movies']);
    Route::get('/search', [JikanController::class, 'search']);
});

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES (Wajib JWT Bearer Token - Semua Role yang Login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    // Endpoint Wajib Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Fitur User & Koleksi Media (Many-to-Many)
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/collection', [UserController::class, 'collection']);
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

    // [UAP QUIZ] Endpoint Quiz: Media Title Guessing (wajib JWT token, identitas user dari auth('api'))
    Route::prefix('quiz')->group(function () {
        Route::post('/questions', [QuizController::class, 'generate']);
        Route::post('/questions/{question}/answer', [QuizController::class, 'answer']);
        Route::get('/score', [QuizController::class, 'score']);
    });

    /*
    |----------------------------------------------------------------------
    | CREATOR STUDIO ROUTES (Wajib JWT Token + Role: creator)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:creator')->group(function () {
        Route::get('/creator/studio', [MediaController::class, 'studio']);
        Route::post('/creator/media', [MediaController::class, 'store']);
        Route::match(['put', 'patch'], '/creator/media/{media}', [MediaController::class, 'update']);
        Route::delete('/creator/media/{media}', [MediaController::class, 'destroy']);
    });
});
