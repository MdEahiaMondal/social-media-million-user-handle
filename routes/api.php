<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:3,1'); // 3 attempts per minute

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1'); // 5 attempts per minute
});

// Protected routes (authentication required)
Route::middleware(['auth:api'])->group(function () {

    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Feed route (optimized for high-scale)
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');

    // Post routes
    Route::prefix('posts')->group(function () {
        Route::get('/', [PostController::class, 'index'])
            ->name('posts.index');

        Route::post('/', [PostController::class, 'store'])
            ->middleware('throttle:10,1') // 10 posts per minute
            ->name('posts.store');

        Route::get('/{id}', [PostController::class, 'show'])
            ->name('posts.show');

        Route::put('/{id}', [PostController::class, 'update'])
            ->name('posts.update');

        Route::delete('/{id}', [PostController::class, 'destroy'])
            ->name('posts.destroy');

        // Post likes
        Route::post('/{post}/like', [LikeController::class, 'togglePostLike'])
            ->middleware('throttle:30,1') // 30 likes per minute
            ->name('posts.like.toggle');

        Route::get('/{post}/likes', [LikeController::class, 'getPostLikes'])
            ->name('posts.likes');

        // Post comments
        Route::get('/{post}/comments', [CommentController::class, 'index'])
            ->name('posts.comments.index');

        Route::post('/{post}/comments', [CommentController::class, 'store'])
            ->middleware('throttle:20,1') // 20 comments per minute
            ->name('posts.comments.store');
    });

    // Comment routes
    Route::prefix('comments')->group(function () {
        Route::post('/{comment}/replies', [CommentController::class, 'reply'])
            ->middleware('throttle:20,1') // 20 replies per minute
            ->name('comments.replies.store');

        Route::delete('/{id}', [CommentController::class, 'destroy'])
            ->name('comments.destroy');

        // Comment likes
        Route::post('/{comment}/like', [LikeController::class, 'toggleCommentLike'])
            ->middleware('throttle:30,1') // 30 likes per minute
            ->name('comments.like.toggle');

        Route::get('/{comment}/likes', [LikeController::class, 'getCommentLikes'])
            ->name('comments.likes');
    });
});
