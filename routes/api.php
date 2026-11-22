<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\SongController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/telegram', [AuthController::class, 'login'])
    ->middleware('throttle:20,1');

Route::get('/files/{file}', [FileController::class, 'show'])
    ->name('files.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/home', [HomeController::class, 'index']);

    // Songs
    Route::get('/songs', [SongController::class, 'index']);
    Route::get('/songs/{song}', [SongController::class, 'show']);
    Route::post('/songs/{song}/play', [SongController::class, 'play']);
    Route::post('/songs/{song}/like', [SongController::class, 'like']);
    Route::delete('/songs/{song}/like', [SongController::class, 'unlike']);
    Route::post('/songs/{song}/download', [SongController::class, 'download'])
        ->middleware('throttle:10,1');
});
