<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use Digbly\Core\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Front-end Routes
|--------------------------------------------------------------------------
|
| In `prefix` mode every language except the default is served under its
| locale segment (e.g. /vi/posts/hello); the default language stays at the
| root. In every other mode the un-prefixed routes are the only ones used.
|
| SetLocale only reads the locale segment after a route has matched, so the
| `{locale}` prefix is still required for the prefixed routes to match.
|
*/

$frontendRoutes = function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/search', [HomeController::class, 'search'])->name('search');

    Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/posts/{slug}', [PostController::class, 'show'])->name('posts.show');

    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
        ->name('comments.store')
        ->middleware('throttle:20,1');

    // Static pages resolve last so they never shadow the reserved routes above.
    Route::get('/{slug}', [PageController::class, 'show'])->name('pages.show');
};

// Locale-prefixed routes are registered first so a two-letter page slug can
// never shadow a language segment.
Route::prefix('{locale}')
    ->where(['locale' => '[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?'])
    ->middleware(SetLocale::class)
    ->name('frontend.locale.')
    ->group($frontendRoutes);

Route::middleware(SetLocale::class)
    ->name('frontend.')
    ->group($frontendRoutes);
