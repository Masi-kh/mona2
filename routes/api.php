<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\FolderController;
use App\Http\Controllers\Api\FriendController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SongController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/telegram', [AuthController::class, 'login'])
    ->middleware('throttle:20,1');

Route::get('/files/{file}', [FileController::class, 'show'])
    ->name('files.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/home', [HomeController::class, 'index']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/songs', [ProfileController::class, 'songs']);

    // Songs
    Route::get('/songs', [SongController::class, 'index']);
    Route::get('/songs/{song}', [SongController::class, 'show']);
    Route::post('/songs/{song}/play', [SongController::class, 'play']);
    Route::post('/songs/{song}/like', [SongController::class, 'like']);
    Route::delete('/songs/{song}/like', [SongController::class, 'unlike']);
    Route::post('/songs/{song}/download', [SongController::class, 'download'])
        ->middleware('throttle:10,1');
    Route::post('/songs/{song}/folders', [FolderController::class, 'addSongToFolders']);

    // Folders
    Route::get('/folders', [FolderController::class, 'index']);
    Route::post('/folders', [FolderController::class, 'store']);
    Route::get('/folders/{folder}', [FolderController::class, 'show']);
    Route::put('/folders/{folder}', [FolderController::class, 'update']);
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy']);
    Route::post('/folders/{folder}/songs', [FolderController::class, 'addSongs']);
    Route::delete('/folders/{folder}/songs/{song}', [FolderController::class, 'removeSong']);

    // Friends
    Route::get('/friends', [FriendController::class, 'index']);
    Route::get('/friends/search', [FriendController::class, 'search']);
    Route::post('/friends/{user:public_id}', [FriendController::class, 'store']);
    Route::delete('/friends/{user:public_id}', [FriendController::class, 'destroy']);
});
