<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Authenticated user's own profile & public profiles
Route::middleware('auth:sanctum')->group(function () {
    // Profile CRUD (bagian Profile User)
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'store']);
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
    Route::get('/profile/{id}', [ProfileController::class, 'showById']);
    Route::match(['put', 'patch'], '/profile/{id}', [ProfileController::class, 'updateById']);
    Route::delete('/profile/{id}', [ProfileController::class, 'destroy']);
    Route::get('/users/{user:username}', [ProfileController::class, 'showUser']);

    // Follow CRUD (bagian Relasi Follow: followers & following)
    Route::get('/follows', [FollowController::class, 'index']);
    Route::post('/follows', [FollowController::class, 'store']);
    Route::get('/follows/{id}', [FollowController::class, 'show']);
    Route::match(['put', 'patch'], '/follows/{id}', [FollowController::class, 'update']);
    Route::delete('/follows/{id}', [FollowController::class, 'destroy']);
    Route::get('/followers', [FollowController::class, 'followers']);
    Route::get('/following', [FollowController::class, 'following']);

    // Chat API routes
    Route::get('/chat-users', [ChatController::class, 'users']);
    Route::apiResource('messages', ChatController::class);
});

// API routes handle the actual data transactions
Route::apiResource('posts', PostController::class)
    ->names('api.posts')
    ->middleware('auth:sanctum');

// Comments API routes
Route::apiResource('comments', CommentController::class);